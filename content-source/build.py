import markdown,re,json,sys,urllib.parse
import os
os.chdir(os.path.dirname(os.path.abspath(__file__)))
OUT='../himachal-tourism/content-updates/'
HT='https://himachaltourism.gov.in/destination/'
def off(s,n=None): return (HT+s+'/','Himachal Tourism: '+(n or s.title()),'distances and local facts')
S={k:off(k) for k in 'kangra chamba shimla kinnaur hamirpur sirmaur mandi bilaspur solan una'.split()}
S['kullu']=off('kullu-2','Kullu'); S['spiti']=off('spiti-valley','Spiti Valley')
S.update({
'incspiti':('https://www.incredibleindia.gov.in/en/himachal-pradesh/spiti-valley','Incredible India: Spiti Valley','permits for foreign visitors'),
'rohtang':('https://milemarked.com/blog/rohtang-pass-ngt-permit-guide','MileMarked: Rohtang permit guide','fees and closed days, checked October 2026'),
'milemark':('https://milemarked.com/blog/rohtang-pass-ngt-permit-guide','MileMarked: Rohtang and Lahaul entry rules','checked October 2026'),
'trib':('https://www.tribuneindia.com/news/himachal/himachal-trek-without-permission-pay-your-rescue-bill','The Tribune: Kangra winter trekking order','December 2026'),
'triundstay':('https://www.dharamshalastay.com/blog/triund-camping-guide','Dharamshala Stay: Triund camping rules and fees','October 2026'),
'birdheeraj':('https://discoverwithdheeraj.com/bir-billing-more-than-paragliding-2/','Discover with Dheeraj: Bir Billing','heights and prices, October 2026'),
'week':('https://www.theweek.in/wire-updates/national/2025/07/14/des63-hp-adventure-activities-ban.html','The Week / PTI: monsoon ban on adventure sports',''),
'cdc':('https://wwwnc.cdc.gov/travel/page/travel-to-high-altitudes','CDC: Travel to high altitudes','altitude advice'),
'hpsdma':('https://www.hpsdma.nic.in/','Himachal Pradesh State Disaster Management Authority','emergency numbers'),
'ghnp':('https://greathimalayannationalpark.org/plan-your-trip/fees-rules-and-guidelines/','Great Himalayan National Park: fees and rules',''),
'kheer':('https://www.himsafar.in/blog/kheerganga-trek-from-kasol-day-trek-guide','Himsafar: Kheerganga camping ban',''),
})
S.pop('asi',None)
P={ # file, author, licence, licence url, alt
'camping':('Camping site at Triund (16260095996).jpg','Ashish Gupta','CC BY 2.0','https://creativecommons.org/licenses/by/2.0/','Tents on the grassy ridge at Triund'),
'rafting':('Himachal Pradesh.jpg','Balaji.B','CC BY-SA 2.0','https://creativecommons.org/licenses/by-sa/2.0/','White-water rafting on the Beas River in Himachal Pradesh'),
'skiing':('Skiing manali.jpg','Saurc zlunag at English Wikipedia','Public domain','','Skiers on the slope at Solang near Manali'),
'ghnp':('Great Himalayan National Park Mountain View.jpg','Pbhuker007','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Snowy ridges seen from the Great Himalayan National Park'),
'mcleod':('McLeodganj, view.jpg','Raghbirkhanna','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','McLeod Ganj on its wooded hillside'),
'kalpa':('Kinner Kailash Mountain Range (edited).jpg','Anubhav Agarwal, edited by UnpetitproleX','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','The Kinner Kailash range above Kalpa at dawn'),
'chitkul':('Chitkul Kinnaur.jpg','Shivendujha','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Snow peaks above Chitkul in Kinnaur'),
'bharmour':('Chaurasi temple complex courtyard (6133608552).jpg','Varun Shiv Kapur','CC BY 2.0','https://creativecommons.org/licenses/by/2.0/','Courtyard of the Chaurasi temple complex in Bharmour'),
'siddu':('Traditional Kulluvi Siddu.jpg','Rajani Gairshail','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Kulluvi siddu, a steamed bread, served with ghee and chutney'),
'sujanpur':('0051123 Narbadeshwar temple, Sujanpur Tira, Himachal Pradesh 008.jpg','Ms Sarah Welch','CC0','https://creativecommons.org/publicdomain/zero/1.0/','Narbadeshwar temple at Sujanpur Tira'),
'rewalsar':('Rewalsar Lake.jpg','Ritpr9','CC BY-SA 3.0','https://creativecommons.org/licenses/by-sa/3.0/','Rewalsar Lake and its town in Mandi district'),
'barot':('Uhl River at Barot Oct 2017 D72 2280.jpg','Timothy Gonsalves','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','The Uhl River at Barot'),
'paonta':('Gurudwara Shri Paonta Sahib.jpg','Aarti Jadli','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Paonta Sahib gurdwara lit up at night'),
'tirthan':('TirthanRiver.jpg','Ankitwadhwa10','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','The Tirthan River in its forested valley'),
'chail':('Mahakali Temple, Chail.jpg','Vinish K Saini','CC BY-SA 2.0','https://creativecommons.org/licenses/by-sa/2.0/','Kali Ka Tibba temple at Chail'),
'narkanda':('Hatu Peak India1.jpg','Gv3101992','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Snow-covered forest on Hatu Peak, seen from Narkanda'),
'p-safety':('Atal Tunnel 01 (cropped).jpg','Jagseer S Sidhu','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Mountain road with crash barriers near the Atal Tunnel'),
'p-altitude':('Kunzum La-29-pass height-choerten-2016-gje.jpg','Gerd Eichmann','CC BY 4.0','https://creativecommons.org/licenses/by/4.0/','Chortens and prayer flags at Kunzum La, about 4,550 m'),
'p-kinnaur':('Nako Lake and Nako Village, Himachal Pradesh.jpg','Snotch','CC BY 2.0','https://creativecommons.org/licenses/by/2.0/','Nako lake and village in Kinnaur in autumn'),
'p-mandi':('Batheri Village Mandi Himachal Jul20 D72 16806.jpg','Timothy A. Gonsalves','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Batheri village and its green fields in Mandi district'),
'p-reach':('Himalayan Queen Train.jpg','Raghavan V','CC BY-SA 3.0','https://creativecommons.org/licenses/by-sa/3.0/','The Himalayan Queen toy train on the Kalka-Shimla line'),
'p-village':('Arnehar House Mandi Himachal Mar18 D72 6034.jpg','Timothy A. Gonsalves','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','A traditional village house with a slate roof in Mandi district'),
'p-respect':('Village Wheat Mandi Himachal Mar19 D72 10092.jpg','Timothy A. Gonsalves','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Wheat terraces around a village in Mandi district'),
'p-responsible':('Forest Etiquette.jpg','Ankitwadhwa10','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','A Hindi forest sign in the Great Himalayan National Park asking visitors to let wildlife roam free'),
'p-roadtrip':('Leo Spiti NH505 Himachal Jun18 D72 6785.jpg','Timothy A. Gonsalves','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','The NH505 highway winding through the mountains near Leo in Kinnaur'),
'p-besttime':('Himalayas from Kullu Valley, Himachal Pradesh.jpg','Dainis Matisons','CC BY 2.0','https://creativecommons.org/licenses/by/2.0/','Snow peaks above the Kullu valley'),
'p-pack':('Kullu Valley, Bus, India.jpg','Vyacheslav Argenberg','CC BY 4.0','https://creativecommons.org/licenses/by/4.0/','A state bus with luggage on its roof on a mountain road in the Kullu valley'),
'p-firsttime':('Kullu Valley near Manali, Himachal Pradesh, India.jpg','UnpetitproleX','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','The Kullu valley near Manali under snow peaks'),
'p-trekking':('Bhirgu lake.jpg','Vishalwiki2606','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Bhrigu Lake ringed by snow above Manali'),
'p-temples':('Bhimakali Temple Complex, Sarahan, Himachal Pradesh.jpg','Rakeshk9548','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','The Bhimakali temple complex at Sarahan'),
'p-paragliding':('Paragliders at Solang Valley, Manali.jpg','Madhumita Das','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','A paraglider over the Solang valley near Manali'),
'p-kangra':('After the overnight snowfall (22357968579).jpg','Ashish Gupta','CC BY 2.0','https://creativecommons.org/licenses/by/2.0/','Fresh snow on the Dhauladhar range in Kangra'),
'p-slow':('Houses Fields Kundakh Mandi Mar26 A7CR 10628.jpg','Timothy A. Gonsalves','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Village houses among terraced fields at Kundakh in Mandi district'),
'p-spiti':('1000 Year loop.jpg','Pranav perspective','CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/','Key Monastery above the Spiti valley at sunset'),
}
FM={'alt':'ht_fact_altitude','time':'ht_fact_time_needed','town':'ht_fact_nearest_town','rail':'ht_fact_nearest_rail','air':'ht_fact_nearest_air'}
# 9.3.0: batches written later keep their sources and photos in JSON files next to their text.
import glob as _g
for fn in sorted(_g.glob('sources-*.json')): S.update({k:tuple(v) for k,v in json.load(open(fn,encoding='utf-8')).items()})
for fn in sorted(_g.glob('photos-*.json')):
    for k,v in json.load(open(fn,encoding='utf-8')).items():
        assert k not in P,k; P[k]=tuple(v)
# Fact-check corrections (facts.json): each becomes a 'fix' update and a line on the Corrections page.
FACTS=json.load(open('facts.json',encoding='utf-8')) if os.path.exists('facts.json') else {'pages':{},'log':''}
FILES=[f for f in ['a%d'%i for i in range(1,30)] if os.path.exists(f+'.txt')]
items=[]; man={}
for f in FILES:
    for chunk in re.split(r'^@@ ',open(f+'.txt',encoding='utf-8').read().replace('@@CORRECTIONS@@',FACTS['log']),flags=re.M)[1:]:
        head,body=chunk.split('\n',1); h=[x.strip() for x in head.split('|')]
        assert len(h)==9,head
        key,typ,slug,label,mode,title,dist,photo,src=h
        meta={}
        while True:
            m=re.match(r'(ex|an|d|f): (.*)\n',body)
            if not m: break
            meta[m[1]]=m[2].strip(); body=body[m.end():]
        body=body.strip()+'\n'
        warn=lambda m:'<div class="ht-warning">'+markdown.markdown(m[1],extensions=['extra'])[3:-4]+'</div>'
        body=re.sub(r'^!! (.*)$',warn,body,flags=re.M)
        html=markdown.markdown(body,extensions=['tables','md_in_html','sane_lists'])
        ss=[S[s] for s in src.split(',') if s in S]
        lis='\n'.join(f'<li><a href="{u}">{n}</a>{", for "+w if w and not re.search(r"20\d\d|ber$",w) else (", "+w if w else "")}</li>' for u,n,w in ss)
        note='Checked in December 2026. Prices, rules and road conditions change, so confirm locally before you go.'
        tail=f'\n<h2>Sources</h2>\n<ul>\n{lis}\n</ul>\n<p><em>{note}</em></p>' if ss else ''
        if src and len(ss)!=len(src.split(',')): print('UNKNOWN SOURCE',key,[x for x in src.split(',') if x not in S])
        if photo and photo not in P: print('UNKNOWN PHOTO',key,photo)
        if mode=='insert': open(OUT+key+'.end.html','w').write(tail.strip()+'\n')
        else: html+=tail
        open(OUT+key+'.html','w').write(html+'\n')
        fields={'last_reviewed':'2026-12-29' if int(f[1:])>=12 else '2026-12-24'}
        if typ=='page': fields={}
        if 'ex' in meta: fields['post_excerpt']=meta['ex']
        if 'an' in meta: fields['answer_first']=meta['an']
        for kv in filter(None,meta.get('f','').split(';')):
            k,v=kv.split('=',1); fields[FM[k]]=v
        if dist and mode=='create': fields['destination_district']=dist
        e=dict(type=typ,slug=slug,label=label,mode=mode,fields=fields)
        if title: e['title']=title
        if 'd' in meta:
            e['desc']=meta['d']
            if len(meta['d'])>158: print('LONG',key,len(meta['d']))
        if photo: e['photo']=photo
        assert key not in man; man[key]=e
man_extra={
 'x-bilaspur':dict(type='district',slug='bilaspur',label='Bilaspur: remove old questions that contradict the new guide',mode='patch',clear=['faq_items','district_faqs','faqs'],fields={}),
 'x-camping':dict(type='activity',slug='camping',label='Camping: photo and search description',mode='patch',photo='camping',fields={},desc='Camping in Himachal: where it is allowed, where it is banned, best months, packing list and what to ask an operator.'),
 'x-kasol':dict(type='destination',slug='kasol',label='Kasol: search description',mode='patch',fields={},desc='Kasol travel guide: real distances, a 3-day plan, Kheerganga day-trek rules, best months and Parvati Valley safety.'),
 'x-safety':dict(type='travel_guide',slug='himachal-travel-safety-tips',label='Travel safety: search description',mode='patch',fields={},desc='Himachal travel safety: emergency numbers, monsoon and snow risks, hill driving, rivers, altitude signs and trek rules.'),
 'x-about':dict(type='page',slug='about',label='About: shorter search description',mode='patch',fields={},desc='About Himachal-tourism.com, an independent guide to the districts, destinations, culture and seasons of Himachal Pradesh.'),
 'x-contact':dict(type='page',slug='contact',label='Contact: shorter search description',mode='patch',fields={},desc='Contact the Himachal-tourism.com team with corrections, guide feedback, content ideas or partnership enquiries.'),
 'x-terms':dict(type='page',slug='terms',label='Terms: shorter search description',mode='patch',fields={},desc='Terms for using Himachal-tourism.com: travel information limits, external links, copyright and corrections.'),
 'x-privacy':dict(type='page',slug='privacy-policy',label='Privacy Policy: remove notes meant for the site owner',mode='patch',fields={},swap=[
  [' This notice must be updated to match the tools actually active on the live website.',' This website loads a Google tag, which helps us measure visits.'],
  ['The exact cookies depend on the services enabled. Review your browser settings to manage cookies, and update this policy whenever tracking or marketing tools change.','The exact cookies depend on the services in use. You can block or delete cookies in your browser settings.'],
  ['To understand aggregate website usage if analytics are enabled.','To understand overall website usage.'],
  [' A production version should add contact and handling procedures appropriate to applicable law.',' If you believe a child has sent us personal information, please contact us.'],
  ['This policy should be reviewed whenever forms, analytics, advertising, newsletter, booking or other third-party services are added or changed. The website owner should insert a verified effective date before relying on this notice.','We may update this policy when the services used on this website change. The latest version is always on this page.'],
  [' Do not publish an email address or other contact detail unless it is monitored and approved for public use.',''],
  ['This is general website copy and is not legal advice. The site owner should verify it against the services actually used and applicable law before publication.','Last updated: 24 December 2026.'],
 ]),
 'y-safety':dict(type='travel_guide',slug='himachal-travel-safety-tips',label='Travel safety: new main photo',mode='photo',photo='p-safety',fields={}),
 'y-altitude':dict(type='post',slug='first-high-altitude-trip-himachal',label='First high-altitude trip: new main photo',mode='photo',photo='p-altitude',fields={}),
 'y-kinnaur':dict(type='post',slug='planning-kinnaur-shoulder-season',label='Kinnaur shoulder season: new main photo',mode='photo',photo='p-kinnaur',fields={}),
 'y-mandi':dict(type='post',slug='why-mandi-deserves-more-than-a-stopover',label='Why Mandi deserves more than a stopover: new main photo',mode='photo',photo='p-mandi',fields={}),
 'y-reach':dict(type='travel_guide',slug='how-to-reach-himachal-pradesh',label='How to reach Himachal: new main photo',mode='photo',photo='p-reach',fields={}),
 'y-village':dict(type='activity',slug='village-culture-experiences',label='Village culture experiences: new main photo',mode='photo',photo='p-village',fields={}),
 'y-respect':dict(type='post',slug='respectful-travel-himachal-villages',label='Respectful travel in villages: new main photo',mode='photo',photo='p-respect',fields={}),
 'y-responsible':dict(type='travel_guide',slug='responsible-tourism-in-himachal-pradesh',label='Responsible tourism: new main photo',mode='photo',photo='p-responsible',fields={}),
 'y-roadtrip':dict(type='travel_guide',slug='himachal-road-trip-guide',label='Road trip guide: new main photo',mode='photo',photo='p-roadtrip',fields={}),
 'y-besttime':dict(type='travel_guide',slug='best-time-to-visit-himachal-pradesh',label='Best time to visit: new main photo',mode='photo',photo='p-besttime',fields={}),
 'y-pack':dict(type='post',slug='what-to-pack-himachal-road-trip',label='What to pack for a road trip: new main photo',mode='photo',photo='p-pack',fields={}),
 'y-firsttime':dict(type='travel_guide',slug='himachal-travel-guide-for-first-time-visitors',label='First-time visitors: new main photo',mode='photo',photo='p-firsttime',fields={}),
 'y-trekking':dict(type='activity',slug='trekking',label='Trekking: new main photo',mode='photo',photo='p-trekking',fields={}),
 'y-temples':dict(type='activity',slug='temple-monastery-visits',label='Temple and monastery visits: new main photo',mode='photo',photo='p-temples',fields={}),
 'y-paragliding':dict(type='activity',slug='paragliding',label='Paragliding: new main photo',mode='photo',photo='p-paragliding',fields={}),
 'y-kangra':dict(type='post',slug='kangra-beyond-dharamshala',label='Kangra beyond Dharamshala: new main photo',mode='photo',photo='p-kangra',fields={}),
 'y-slow':dict(type='post',slug='why-slow-travel-works-in-himachal-pradesh',label='Slow travel: new main photo',mode='photo',photo='p-slow',fields={}),
 'f-bilaspur-desc':dict(type='district',slug='bilaspur',label='Bilaspur: shorter description in AIOSEO',mode='fix',fields={},swap=[],desc='Bilaspur travel guide: Gobind Sagar Lake, Naina Devi temple, Bhakra Dam, Kandrour Bridge, fairs, best time to visit and travel tips.'),
 # District pages read search text from their own SEO fields, so the AIOSEO-only change above did not show.
 's-bilaspur':dict(type='district',slug='bilaspur',label='Bilaspur: shorter search description',mode='seo',fields={},desc='Bilaspur travel guide: Gobind Sagar Lake, Naina Devi temple, Bhakra Dam, Kandrour Bridge, fairs, best time to visit and travel tips.'),
 's-hamirpur':dict(type='district',slug='hamirpur',label='Hamirpur: shorter search title',mode='seo',fields={},seo_title='Hamirpur, Himachal Pradesh: Places to Visit & Travel Guide'),
 's-balak-nath':dict(type='destination',slug='baba-balak-nath',label='Baba Balak Nath: shorter search title',mode='seo',fields={},seo_title='Baba Balak Nath Temple, Deotsidh: Best Time & How to Reach'),
 's-rohtang':dict(type='destination',slug='rohtang-pass-atal-tunnel',label='Rohtang and Atal Tunnel: shorter search title',mode='seo',fields={},seo_title='Rohtang Pass and Atal Tunnel Guide: Best Time, How to Reach'),
 's-jibhi':dict(type='destination',slug='jibhi-jalori-pass',label='Jibhi and Jalori Pass: shorter search title',mode='seo',fields={},seo_title='Jibhi and Jalori Pass Guide: Places, Best Time, How to Reach'),
 'f-team-name':dict(type='page',slug='about-the-team',label='About the team: full name and a few lines about Sumeet Kaura',mode='fix',fields={},swap=[['<h2>Sumeet, founder and editor</h2>','<h2>Sumeet Kaura, founder and editor</h2>'],['<p>Sumeet started Himachal-tourism.com','<p>Sumeet Kaura started Himachal-tourism.com'],['makes the final call on corrections.</p>','makes the final call on corrections.</p>\n<p>Sumeet set up the site to give travellers one clear, honest place to plan a trip to Himachal Pradesh, district by district. Each guide is written to answer what Sumeet would want to know before setting out: how to get there, when to go, what it costs and what to check first. You can reach Sumeet directly through the <a href="/contact/">Contact</a> page.</p>'],['is run and edited by Sumeet, who','is run and edited by Sumeet Kaura, who']]),
 'y-spiti':dict(type='destination',slug='spiti-valley',label='Spiti Valley: new main photo',mode='photo',photo='p-spiti',fields={}),
}
def php(v):
    if isinstance(v,dict): return 'array('+','.join(php(k)+'=>'+php(x) for k,x in v.items())+')'
    if isinstance(v,(list,tuple)): return 'array('+','.join(map(php,v))+')'
    return "'"+str(v).replace('\\','\\\\').replace("'","\\'")+"'"
old=['bilaspur','kasol','camping','safety']
# 9.3.1: free Wikimedia photos replace old photos with no known source. Only keys present in photos-r*.json are used.
REPHOTO={'r-manali':('destination','manali','Manali'),'r-shimla':('destination','shimla','Shimla'),'r-dharamshala':('destination','dharamshala','Dharamshala'),
 'r-dalhousie':('destination','dalhousie','Dalhousie'),'r-khajjiar':('destination','khajjiar','Khajjiar'),'r-kasol':('destination','kasol','Kasol'),
 'r-triund':('destination','triund','Triund'),'r-bir':('destination','bir-billing','Bir Billing'),'r-palampur':('destination','palampur','Palampur'),
 'r-teagardens':('destination','kangra-valley-tea-gardens','Kangra tea gardens'),'r-kasauli':('destination','kasauli','Kasauli'),
 'r-chintpurni':('destination','chintpurni','Chintpurni'),'r-renuka':('destination','renuka-lake','Renuka Lake'),'r-nainadevi':('destination','naina-devi','Naina Devi'),
 'r-chamba':('destination','chamba-town','Chamba town'),'r-baijnath':('destination','baijnath','Baijnath'),'r-sangla':('destination','sangla-valley','Sangla Valley'),
 'r-kangrafort':('destination','kangra-fort','Kangra Fort'),'r-masroor':('destination','masroor-rock-cut-temples','Masroor temples'),'r-prashar':('destination','prashar-lake','Prashar Lake'),
 'r-d-kangra':('district','kangra','Kangra district'),'r-d-kullu':('district','kullu','Kullu district'),'r-d-shimla':('district','shimla','Shimla district'),
 'r-d-mandi':('district','mandi','Mandi district'),'r-d-chamba':('district','chamba','Chamba district'),'r-d-kinnaur':('district','kinnaur','Kinnaur district'),
 'r-d-lahaulspiti':('district','lahaul-and-spiti','Lahaul and Spiti district'),'r-d-solan':('district','solan','Solan district'),'r-d-sirmaur':('district','sirmaur','Sirmaur district'),
 'r-d-una':('district','una','Una district'),'r-d-hamirpur':('district','hamirpur','Hamirpur district'),'r-d-bilaspur':('district','bilaspur','Bilaspur district'),
 'r-home':('page','home','Homepage'),'r-balaknath':('destination','baba-balak-nath','Baba Balak Nath')}
for k,(t,slug,name) in REPHOTO.items():
    pk=k if k in P else {'r-d-una':'r-chintpurni'}.get(k)  # Una: no good free district photo, so it shares the Chintpurni temple photo
    if pk in P: man_extra['z-'+k[2:]]=dict(type=t,slug=slug,label=name+': free main photo',mode='photo',photo=pk,fields={})
# Blog review (blog-review.json): clearer FAQ answers, more internal links, latest rules. Each becomes a b-* fix item.
if os.path.exists('blog-review.json'):
    # A page with an earlier fact-check fix already uses the fix backup slot, so its review edit gets its own ('review').
    _fixed={v['slug'] for v in FACTS['pages'].values()}
    for k,v in json.load(open('blog-review.json',encoding='utf-8'))['pages'].items():
        man_extra['b-'+k]=dict(type='post',slug=v['slug'],label=v['label']+': clearer answers and more links (Dec 2026 review)',mode='review' if v['slug'] in _fixed else 'fix',fields={'last_reviewed':'2026-12-27'},swap=v['swap'])
for _lf in sorted(_g.glob('links-*.json')):
    # Links from older pages to new ones. A page that already has a fix uses the separate 'review' slot.
    _fixed2={v['slug'] for v in FACTS['pages'].values()}
    for k,v in json.load(open(_lf,encoding='utf-8'))['pages'].items():
        man_extra['l-'+k]=dict(type=v['type'],slug=v['slug'],label=v['label']+': links to the new trek, route and road status pages',mode='review' if v['slug'] in _fixed2 else 'fix',fields={},swap=v['swap'])
for k,slug,t in [('hampta','hampta-pass','Hampta Pass Trek: Route, Best Time, Permits and Tips'),
                 ('bhrigu','bhrigu-lake','Bhrigu Lake Trek: Route from Gulaba, Best Time, Tips'),
                 ('kheerganga','kheerganga','Kheerganga Trek: Day-Trek Rules, Route and Best Time'),
                 ('kareri','kareri-lake','Kareri Lake Trek: Route, Best Time and Winter Rules'),
                 ('beaskund','beas-kund','Beas Kund Trek from Solang: Route, Best Time, Tips')]:
    man_extra['s-trek-'+k]=dict(type='destination',slug=slug,label=t.split(':')[0]+': clearer search title',mode='seo',fields={},seo_title=t)
for k,slug,t in [('winter','winter-road-trip-safety-himachal','Himachal Winter Road Trip Safety: Snow Driving Guide'),
                 ('newyear','new-year-in-himachal','New Year in Himachal 2027: Best Places, Snow and Tips'),
                 ('january','himachal-in-january','Himachal in January 2027: Snow, Weather and Events')]:
    man_extra['s-blog-'+k]=dict(type='post',slug=slug,label='Blog: '+t.split(':')[0]+': shorter search title',mode='seo',fields={},seo_title=t)
# SEO audit, 30 Dec 2026: the 8 main destinations had a generic title and description.
for slug,t,d in [
    ('manali','Manali Travel Guide: Places, Best Time, How to Reach','Manali (2,050 m) in 3 days: Old Manali, Solang, Naggar, the Atal Tunnel and the Rohtang permit, best months, how to reach and safety tips.'),
    ('shimla','Shimla Travel Guide: Places, Toy Train and Best Time','Shimla (2,200 m) on foot: the Ridge, Mall, Christ Church and Jakhoo, day trips to Kufri and Narkanda, a 3-day plan and the Kalka toy train.'),
    ('kasol','Kasol Travel Guide: Parvati Valley, Kheerganga, Best Time','Kasol (1,580 m) in the Parvati Valley: Manikaran, Tosh, the Kheerganga day-trek rule, a 3-day plan, best months and the road from Bhuntar.'),
    ('dalhousie','Dalhousie Travel Guide: Places, Khajjiar, Best Time','Dalhousie, the 1850s hill town on five hills: Gandhi and Subhash Chowk, Panchpula, a Khajjiar day, a 2-day plan and Pathankot, 80 km away.'),
    ('khajjiar','Khajjiar Travel Guide: Meadow, Lake, Best Time, How to Reach','Khajjiar (1,900 m): the cedar-ringed meadow, lake and Khajji Nag temple, how to beat the noon crowds, best months and the road from Dalhousie.'),
    ('spiti-valley','Spiti Valley Travel Guide: Routes, Permits, Best Time','Spiti trip planning: Kaza (3,800 m), monasteries and fossil villages, the Shimla and Manali routes, permits, a 7-day plan and the best months.'),
    ('kasauli','Kasauli Travel Guide: Places, Weekend Plan, How to Reach','Kasauli (1,900 m), a quiet cantonment 35 km from Kalka: the Upper and Lower Mall, Christ Church, Gilbert Trail, a 2-day plan and how to reach.'),
    ('sangla-valley','Sangla Valley Travel Guide: Chitkul, Kamru, Best Time','Sangla and the Baspa Valley in Kinnaur: Kamru fort, Batseri, Rakcham and Chitkul, a 3-day plan, best months and the road via Karcham.')]:
    man_extra['s-dest-'+slug]=dict(type='destination',slug=slug,label=t.split(':')[0]+': specific search title and description',mode='seo',fields={},seo_title=t,desc=d)
# Blog posts that took the district guides' searches: give them their own angle.
for k,slug,t in [('mandi','why-mandi-deserves-more-than-a-stopover','Mandi Beyond a Stopover: Rewalsar, Prashar Lake, Barot'),
                 ('kangra','kangra-beyond-dharamshala','Kangra Beyond Dharamshala: Palampur, Bir and Heritage'),
                 ('villages','respectful-travel-himachal-villages','Village Etiquette in Himachal: How to Visit Respectfully')]:
    man_extra['s-blog-'+k]=dict(type='post',slug=slug,label='Blog: '+t.split(':')[0]+': own search angle',mode='seo',fields={},seo_title=t)
man_extra['s-road']=dict(type='travel_guide',slug='himachal-road-status',label='Road and pass status: title that matches the page',mode='seo',fields={},
    seo_title='Himachal Road and Pass Status: Winter Closures, How to Check',
    desc='Which Himachal passes close in winter, the latest road reports from news outlets, and how to check a road yourself before you drive: 112, 1070, 1077.')
man_extra['e-editorial']=dict(type='page',slug='editorial-policy',label='Editorial policy: say plainly that the daily news round-up is automatic',mode='fix',fields={},
    swap=[['A person reviews every page before it is published','A person reviews every guide and blog post before it is published'],
          ['that did not happen.</p>','that did not happen.</p><p>The one exception is the daily news round-up in our <a href="/himachal-news/">News</a> section. A script puts it together each morning from headlines published by established news outlets and links to their reports. No person reviews it before it goes live, each round-up says so, and we keep these round-ups out of search results. Our guides never rely on a round-up alone.</p>']])
man_extra['e-winter-links']=dict(type='post',slug='winter-road-trip-safety-himachal',label='Winter road trip post: link to the New Year and January guides',mode='fix',fields={},
    swap=[['<h2>Frequently asked questions</h2>','<h2>Plan your winter dates</h2><p>If you are going over the holidays, read <a href="/new-year-in-himachal/">New Year in Himachal</a> for where to stay and how busy the roads get. For snow, cold and events later in the season, see <a href="/himachal-in-january/">Himachal in January</a>.</p><h2>Frequently asked questions</h2>']])
# Rule changes (rules-*.json, see apply_rules.py): the same swaps, applied to the live pages.
for _rf in sorted(_g.glob('rules-*.json')):
    for k,v in json.load(open(_rf,encoding='utf-8'))['pages'].items():
        man_extra['k-'+k]=dict(type=v['type'],slug=v['slug'],label=v['label']+': winter trekking rule update',mode='rule',fields={},
            swap=[[o,re.sub(r'\[([^\]]+)\]\((https?://[^)]+)\)',r'<a href="\2">\1</a>',n)] for o,n in v['swap']])
for k,v in FACTS['pages'].items(): man_extra['f-'+k]=dict(type=v['type'],slug=v['slug'],label=v['label']+': fact-check corrections',mode='fix',fields={},swap=v['swap'])
order=list(man_extra.items())+sorted(man.items(),key=lambda kv:['create','replace','insert'].index(kv[1]['mode']))
with open(OUT+'manifest.php','w') as f:
    f.write("<?php\n/** Built list of page updates. See inc/content-updates.php. */\nif (!defined('ABSPATH')) exit;\nreturn array(\n'items'=>array(\n"+''.join(f"  {php(k)}=>{php(v)},\n" for k,v in order)+"),\n'photos'=>array(\n"+''.join(f"  {php(k)}=>{php(dict(zip(('file','author','licence','url','alt'),v)))},\n" for k,v in P.items())+"));\n")
print(len(man),{m:sum(1 for e in man.values() if e['mode']==m) for m in('create','replace','insert')})
# checks
import glob
live={(dict(destinations='destination',districts='district',**{'travel-guides':'travel_guide','things-to-do':'activity'}).get(u.strip('/').split('/')[0]),u.strip('/').split('/')[-1]) if u.count('/')==3 else ('post',u.strip('/')) for u in open(r'C:/Users/suddi/AppData/Local/Temp/claude/s/786185246109/scratchpad/live-urls.txt') if u.strip()} if os.path.exists(r'C:/Users/suddi/AppData/Local/Temp/claude/s/786185246109/scratchpad/live-urls.txt') else set()
slugs=live|{('post',x) for x in ('contact','about','corrections','editorial-policy','about-the-team','privacy-policy','terms','himachal-news','winter-road-trip-safety-himachal','new-year-in-himachal','himachal-in-january')}|{(e['type'],e['slug']) for e in man.values()}|{('destination','kasol'),('district','bilaspur'),('travel_guide','himachal-travel-safety-tips'),('activity','camping')}
base={'destinations':'destination','districts':'district','travel-guides':'travel_guide','things-to-do':'activity'}
for k in man:
    h=open(OUT+k+'.html').read()
    if '**' in h or '](' in h or '!!' in h: print('RAW MD',k)
    for u in re.findall(r'href="(/[^"]*)"',h):
        p=u.strip('/').split('/')
        t=(base.get(p[0]),p[1]) if len(p)==2 else ('post',p[0])
        if t not in slugs: print('BAD LINK',k,u)
    if '—' in h: print('EMDASH',k)
