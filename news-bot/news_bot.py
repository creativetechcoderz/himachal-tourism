"""Daily Himachal travel update for the News section.

Reads today's Himachal headlines from Google News, keeps the ones that matter to
travellers from known outlets, groups them by topic with links and a tip, and
publishes one round-up as a News post through the WordPress REST API. No AI is
used, so the post never states anything the outlets did not report. Posts
nothing when there is nothing new.

Environment: WP_URL, WP_USER, WP_APP_PASSWORD.
Run with --dry-run to print the post instead of publishing it.
"""
import base64, datetime as dt, email.utils, html, json, os, re, sys, urllib.error, urllib.parse, urllib.request
import xml.etree.ElementTree as ET

WP_URL = os.environ.get('WP_URL', 'https://himachal-tourism.com').rstrip('/')
DRY = '--dry-run' in sys.argv
UA = 'HimachalNewsBot/1.2 (+https://himachal-tourism.com/himachal-news/)'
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
            title = re.sub(r'\s+\|\s+[^|]{2,40}$', '', title).strip()  # "| India News", "| Hindustan Times"
            try: when = email.utils.parsedate_to_datetime(it.findtext('pubDate'))
            except Exception: continue
            key = re.sub(r'\W+', ' ', title.lower()).strip()
            if when < since or key in seen or not any(src.lower() == t.lower() for t in TRUSTED): continue
            if re.search(r'\bvideo\b|\bwatch\b|in pics|photos:|\blive updates\b|\bquiz\b', title, re.I): continue
            # Another state named and Himachal not: skip (Mandi and Kangra are also place names in J&K).
            # Another state named before Himachal: the story is mainly about that state.
            other = re.search(r'jammu|kashmir|j&k|\bj-k\b|ladakh|uttarakhand|poonch|srinagar|punjab|haryana|nepal', title, re.I)
            if other and 'himachal' in title.lower() and other.start() < title.lower().index('himachal'): continue
            # A month other than this, last or next one in the title: an old story Google re-dated.
            now = dt.datetime.now(IST)
            ok = {(now.month + d - 1) % 12 + 1 for d in (-1, 0, 1)}
            names = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec']
            ms = re.findall(r'\b(jan(?:uary)?|feb(?:ruary)?|march|april|may(?= \d)|june|july|aug(?:ust)?|sept?(?:ember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\b', title, re.I)
            if any(names.index(m.lower()[:3]) + 1 not in ok for m in ms): continue
            if 'himachal' not in title.lower() and re.search(r'jammu|kashmir|j&k|\bj-k\b|ladakh|uttarakhand|poonch|srinagar|punjab|haryana|nepal', title, re.I): continue
            if 'himachal' not in title.lower() and not re.search(r'shimla|manali|rohtang|atal tunnel|spiti|kinnaur|kullu|dharamshala|chamba|kangra|mandi|solan|kasauli|dalhousie', title, re.I): continue
            seen.add(key)
            items.append({'n': len(items) + 1, 'title': title, 'source': src, 'link': it.findtext('link'), 'time': when.astimezone(IST).strftime('%d %b, %H:%M'), 'when': when})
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
        # Links now go to the outlets, so also remember the headlines themselves.
        used |= {html.unescape(t) for t in re.findall(r'<li><a [^>]+>([^<]+)</a>', p['content']['rendered'])}
    today = dt.datetime.now(IST).strftime('%Y-%m-%d')
    return used, any(p['date'].startswith(today) for p in posts)


CATS = [
    ('Weather and snow', 'weather', r'snow|rain|weather|\bimd\b|alert|cold|avalanche|fog|temperature|storm|forecast|frost',
     'Check the IMD forecast on the morning you travel. For high roads in winter, carry warm layers and ask locally whether chains are needed.'),
    ('Roads and traffic', 'roads', r'(?<!mall )\broads?\b|highway|landslide|traffic|\bjam|tunnel|hrtc|\bbus|closed|stranded|vehicle|rohtang|atal|challan|drive',
     'Start early, allow extra time for jams and closures, and check local police traffic updates before you drive.'),
    ('Tourism and events', 'events', r'festival|fair\b|carnival|tourist|tourism|new year|trek|celebrat|hotel|winter sport|skiing',
     'Book stays ahead for holidays and festivals, and expect crowds in the popular towns.'),
]


def similar(a, b):
    """Two headlines about the same story: they share 3 or more key words."""
    common = {'himachal', 'pradesh', 'the', 'and', 'for', 'with', 'amid', 'after', 'from', 'today', 'issued'}
    w = lambda t: set(re.findall(r'[a-z0-9]{3,}', t.lower())) - common
    wa, wb = w(a), w(b)
    return bool(wa and wb) and (len(wa & wb) >= 3 or len(wa & wb) / len(wa | wb) >= 0.4)


ACCIDENT = r'crash|accident|killed|dead\b|death|injur|gorge|skid|fell into|plunge'


def roundup(items):
    """Group headlines by topic, with links. No AI, so nothing is added that the outlets did not report."""
    for i in items:
        # Accidents are road news, even when the headline also says tourists.
        i['cat'] = 1 if re.search(ACCIDENT, i['title'], re.I) else next((n for n, (_, _, rx, _) in enumerate(CATS) if re.search(rx, i['title'], re.I)), None)
    groups, used = [], []
    for n, (name, short, rx, tip) in enumerate(CATS):
        picked = []
        for i in sorted((i for i in items if i['cat'] == n), key=lambda i: i['when'], reverse=True):
            # One story once on the page, even if two outlets or two topics carry it.
            if any(similar(i['title'], j['title']) for j in used) or any(i['source'] == j['source'] for j in picked): continue
            picked.append(i); used.append(i)
            if len(picked) == 4: break
        if picked: groups.append((name, short, tip, picked))
    return groups


def publisher_link(link):
    """The outlet's own article address behind a Google News link, or None if Google does not give it."""
    try:
        gid = urllib.parse.urlparse(link).path.split('/')[-1]
        page = get('https://news.google.com/articles/' + gid)
        sg = re.search(r'data-n-a-sg="([^"]+)"', page); ts = re.search(r'data-n-a-ts="([^"]+)"', page)
        if not (sg and ts): return None
        inner = json.dumps(['garturlreq', [['X', 'X', ['X', 'X'], None, None, 1, 1, 'US:en', None, 1, None, None, None, None, None, 0, 1], 'X', 'X', 1, [1, 1, 1], 1, 1, None, 0, 0, None, 0], gid, int(ts.group(1)), sg.group(1)])
        out = get('https://news.google.com/_/DotsSplashUi/data/batchexecute', ('f.req=' + urllib.parse.quote(json.dumps([[['Fbv4je', inner]]]))).encode(),
                  {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'})
        url = json.loads(json.loads(out.split('\n\n')[1])[0][2])[1]
        return url if re.match(r'https?://', url) and 'news.google.com' not in url else None
    except Exception:
        return None


def resolve_links(groups):
    """Link to the outlets themselves. A story Google will not resolve keeps its Google News link."""
    import time
    for _, _, _, picked in groups:
        for i in picked:
            if 'news.google.com' in (i['link'] or ''):
                i['link'] = publisher_link(i['link']) or i['link']
                time.sleep(1)
    # Video clips are not reports a traveller can read.
    video = re.compile(r'/videos?/|/shorts/|videoshow|short-videos|/et-tv/|/watch/|youtube\.com', re.I)
    for g in groups: g[3][:] = [i for i in g[3] if not video.search(i['link'] or '')]
    groups[:] = [g for g in groups if g[3]]


def build_html(groups):
    e = lambda s: html.escape(str(s), quote=False)
    a = lambda i: f'<a href="{html.escape(i["link"])}" rel="nofollow noopener" target="_blank">{e(i["title"])}</a>'
    parts = ['<p class="ht-news-note"><em>Today\'s travel news for Himachal Pradesh from established news outlets, grouped by topic. '
             'Follow the links for the full reports. Conditions change quickly: check the '
             '<a href="https://mausam.imd.gov.in/" rel="nofollow noopener" target="_blank">IMD forecast</a> and local police traffic updates before you set out.</em></p>']
    for name, short, tip, picked in groups:
        li = '\n'.join(f'<li>{a(i)} <span class="ht-news-source">({e(i["source"])}, {e(i["time"])} IST)</span></li>' for i in picked)
        parts.append(f'<h2>{e(name)}</h2>\n<ul>\n{li}\n</ul>\n<p><strong>For travellers:</strong> {e(tip)}</p>')
    parts.append('<p class="ht-news-note"><em>This page is put together automatically each morning from news headlines. '
                 'Himachal-tourism.com is not responsible for the linked reports. Spotted a problem? Tell us on the <a href="/contact/">Contact</a> page.</em></p>')
    return '\n'.join(parts)


def main():
    items = headlines()
    used, done_today = already_used()
    if done_today and not DRY:
        print('Today\'s update is already published.'); return
    old_titles = [u for u in used if not u.startswith('http')]
    items = [i for i in items if i['link'] not in used and not any(similar(i['title'], t) for t in old_titles)]
    print(len(items), 'new headlines from trusted outlets')
    if len(items) < 2:
        print('Not enough news today. Nothing posted.'); return
    groups = roundup(items)
    resolve_links(groups)
    count = sum(len(g[3]) for g in groups)
    if count < 2:
        print('Nothing useful to travellers today. Nothing posted.'); return
    content = build_html(groups)
    date = dt.datetime.now(IST).strftime('%d %b %Y').lstrip('0')
    topics = [g[1] for g in groups]
    topic_text = topics[0] if len(topics) == 1 else ', '.join(topics[:-1]) + ' and ' + topics[-1]
    title = f'Himachal Travel Update, {date}: ' + topic_text.replace('weather', 'Snow and Weather').replace('roads', 'Roads').replace('events', 'Events')
    long_date = dt.datetime.now(IST).strftime('%d %B %Y').lstrip('0')
    excerpt = f'Himachal travel news for {long_date}: {topic_text}, with links to {count} reports from news outlets and tips for travellers.'
    post = {'title': title, 'content': content, 'excerpt': excerpt, 'status': 'publish'}
    if DRY:
        print(title); print(excerpt); print(content); return
    auth = base64.b64encode(f"{os.environ['WP_USER']}:{os.environ['WP_APP_PASSWORD']}".encode()).decode()
    r = json.loads(get(f'{WP_URL}/wp-json/wp/v2/himachal_news', json.dumps(post).encode(),
                       {'Authorization': 'Basic ' + auth, 'Content-Type': 'application/json'}, 'POST'))
    print('Published', r.get('link'))


if __name__ == '__main__':
    main()
