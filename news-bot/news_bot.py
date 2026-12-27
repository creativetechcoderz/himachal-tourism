"""Daily Himachal travel update for the News section.

Reads today's Himachal headlines from Google News, keeps the ones that matter to
travellers from known outlets, asks a free GitHub Models AI to write one short
round-up in its own words, and publishes it as a News post through the
WordPress REST API. Posts nothing when there is nothing new.

Environment: GITHUB_TOKEN (models: read), WP_URL, WP_USER, WP_APP_PASSWORD.
Run with --dry-run to print the post instead of publishing it.
"""
import base64, datetime as dt, email.utils, html, json, os, re, sys, urllib.error, urllib.parse, urllib.request
import xml.etree.ElementTree as ET

WP_URL = os.environ.get('WP_URL', 'https://himachal-tourism.com').rstrip('/')
MODEL = os.environ.get('NEWS_MODEL', 'openai/gpt-4o-mini')
DRY = '--dry-run' in sys.argv
UA = 'HimachalNewsBot/1.0 (+https://himachal-tourism.com/news/)'
IST = dt.timezone(dt.timedelta(hours=5, minutes=30))

QUERIES = [
    'Himachal (snowfall OR rain OR weather OR IMD OR alert) when:1d',
    'Himachal (road OR highway OR landslide OR traffic OR HRTC OR bus) when:1d',
    'Himachal (Rohtang OR "Atal Tunnel" OR Manali OR Shimla OR Spiti OR Kinnaur OR Dharamshala) when:1d',
    'Himachal (tourism OR tourists OR festival OR fair OR carnival OR trek) when:1d',
]
# Outlets with an editorial desk. Others are skipped.
TRUSTED = ['The Tribune', 'The Hindu', 'The Times of India', 'Hindustan Times', 'The Indian Express', 'Indian Express',
           'ANI News', 'DD News', 'PTI', 'Press Trust of India', 'NDTV', 'India Today', 'The Economic Times',
           'Business Standard', 'Outlook India', 'Deccan Herald', 'News18', 'The Statesman', 'Amar Ujala',
           'Dainik Bhaskar', 'Bhaskar English', 'The Daily Jagran', 'Jagran', 'Down To Earth', 'Mint', 'Livemint',
           'Press Information Bureau', 'PIB']


def get(url, data=None, headers=None, method=None):
    req = urllib.request.Request(url, data=data, headers={'User-Agent': UA, **(headers or {})}, method=method)
    with urllib.request.urlopen(req, timeout=60) as r:
        return r.read().decode('utf-8', 'replace')


def headlines():
    seen, items = set(), []
    since = dt.datetime.now(dt.timezone.utc) - dt.timedelta(hours=30)
    for q in QUERIES:
        url = 'https://news.google.com/rss/search?' + urllib.parse.urlencode({'q': q, 'hl': 'en-IN', 'gl': 'IN', 'ceid': 'IN:en'})
        for it in ET.fromstring(get(url)).iter('item'):
            src = (it.findtext('source') or '').strip()
            title = html.unescape(it.findtext('title') or '')
            title = re.sub(r'\s+-\s+' + re.escape(src) + r'$', '', title).strip() if src else title
            try: when = email.utils.parsedate_to_datetime(it.findtext('pubDate'))
            except Exception: continue
            key = re.sub(r'\W+', ' ', title.lower()).strip()
            if when < since or key in seen or not any(src.lower() == t.lower() for t in TRUSTED): continue
            if 'himachal' not in title.lower() and not re.search(r'shimla|manali|rohtang|atal tunnel|spiti|kinnaur|kullu|dharamshala|chamba|kangra|mandi|solan|kasauli|dalhousie', title, re.I): continue
            seen.add(key)
            items.append({'n': len(items) + 1, 'title': title, 'source': src, 'link': it.findtext('link'), 'time': when.astimezone(IST).strftime('%d %b, %H:%M')})
    return items[:40]


def already_used():
    """Headlines and links used in the last 7 days of News posts, so stories are not repeated."""
    after = (dt.datetime.now(dt.timezone.utc) - dt.timedelta(days=7)).strftime('%Y-%m-%dT%H:%M:%S')
    try:
        posts = json.loads(get(f'{WP_URL}/wp-json/wp/v2/himachal_news?per_page=20&after={after}&_fields=content,date'))
    except Exception:
        return set(), False
    used = set()
    for p in posts:
        used |= set(re.findall(r'href="([^"]+)"', p['content']['rendered']))
    today = dt.datetime.now(IST).strftime('%Y-%m-%d')
    return used, any(p['date'].startswith(today) for p in posts)


def write(items):
    prompt = f"""You edit the daily travel update for himachal-tourism.com, an independent travel guide to Himachal Pradesh, India.

Below are today's headlines (number, outlet, time IST, headline). You only have the headlines, not the articles.

Pick the 3 to 5 stories that matter most to someone travelling in Himachal Pradesh in the next few days: weather alerts, snow, road or tunnel closures, traffic, bus services, permits, safety, festivals and events. Skip politics, crime, business and anything not useful to a traveller. Merge headlines about the same story and cite all of them.

Rules:
- State only what the headlines say. Do not add numbers, places, dates or causes that are not in them. If headlines disagree, say "reports differ".
- Write in your own words. Do not copy a headline sentence.
- Plain British English, short sentences, no hype, no emojis.
- For each story add one practical line for travellers (for example: carry chains, start early, check the forecast, expect jams). Keep it general and safe.
- If fewer than 2 stories are useful to travellers, return {{"skip": true}}.

Return JSON only:
{{"skip": false,
  "title": "short headline for the whole update, under 70 characters, naming the main story",
  "summary": "one sentence, under 150 characters, for the search description",
  "stories": [{{"heading": "under 60 characters", "text": "2 to 3 sentences", "tip": "one sentence", "sources": [headline numbers]}}]}}

Headlines:
""" + '\n'.join(f"{i['n']}. [{i['source']}, {i['time']}] {i['title']}" for i in items)
    body = json.dumps({'model': MODEL, 'temperature': 0.2, 'response_format': {'type': 'json_object'},
                       'messages': [{'role': 'user', 'content': prompt}]}).encode()
    head = {'Authorization': 'Bearer ' + os.environ['GITHUB_TOKEN'], 'Content-Type': 'application/json', 'Accept': 'application/json'}
    for url in ('https://models.github.ai/inference/chat/completions', 'https://models.inference.ai.azure.com/chat/completions'):
        try:
            raw = get(url, body, head)
            r = json.loads(raw)
            return json.loads(r['choices'][0]['message']['content'])
        except urllib.error.HTTPError as ex:
            print('AI service', url, 'answered', ex.code, ex.read()[:300])
        except (ValueError, KeyError) as ex:
            print('AI service', url, 'gave an unexpected answer:', repr(raw[:300]))
    sys.exit('No AI service answered. Nothing posted.')


def build_html(out, items):
    by_n = {i['n']: i for i in items}
    e = lambda s: html.escape(str(s), quote=False)
    parts = ['<p class="ht-news-note"><em>Today\'s main travel news for Himachal Pradesh, summarised from the reports linked below. '
             'Conditions change quickly: check the <a href="https://mausam.imd.gov.in/" rel="nofollow noopener" target="_blank">IMD forecast</a> '
             'and local police traffic updates before you set out.</em></p>']
    for s in out['stories']:
        srcs = [by_n[n] for n in s.get('sources', []) if n in by_n]
        if not srcs: continue
        links = ', '.join(f'<a href="{html.escape(i["link"])}" rel="nofollow noopener" target="_blank">{e(i["source"])}</a>' for i in srcs[:3])
        parts.append(f'<h2>{e(s["heading"])}</h2>\n<p>{e(s["text"])}</p>\n<p><strong>For travellers:</strong> {e(s["tip"])}</p>\n<p class="ht-news-sources">Source: {links}</p>')
    parts.append('<p class="ht-news-note"><em>This update is written automatically each morning from news headlines and is not checked by an editor before it goes live. '
                 'Follow the links for the full reports. Spotted a mistake? Tell us on the <a href="/contact/">Contact</a> page.</em></p>')
    return '\n'.join(parts), len(parts) - 2


def main():
    items = headlines()
    used, done_today = already_used()
    if done_today and not DRY:
        print('Today\'s update is already published.'); return
    items = [i for i in items if i['link'] not in used]
    print(len(items), 'new headlines from trusted outlets')
    if len(items) < 2:
        print('Not enough news today. Nothing posted.'); return
    out = write(items)
    if out.get('skip'):
        print('Nothing useful to travellers today. Nothing posted.'); return
    content, n = build_html(out, items)
    if n < 2:
        print('Too few stories with sources. Nothing posted.'); return
    date = dt.datetime.now(IST).strftime('%-d %B %Y') if os.name != 'nt' else dt.datetime.now(IST).strftime('%d %B %Y').lstrip('0')
    title = f"Himachal travel update, {date}: {out['title']}"
    post = {'title': title, 'content': content, 'excerpt': out.get('summary', '')[:155], 'status': 'publish'}
    if DRY:
        print(title); print(post['excerpt']); print(content); return
    auth = base64.b64encode(f"{os.environ['WP_USER']}:{os.environ['WP_APP_PASSWORD']}".encode()).decode()
    r = json.loads(get(f'{WP_URL}/wp-json/wp/v2/himachal_news', json.dumps(post).encode(),
                       {'Authorization': 'Basic ' + auth, 'Content-Type': 'application/json'}, 'POST'))
    print('Published', r.get('link'))


if __name__ == '__main__':
    main()
