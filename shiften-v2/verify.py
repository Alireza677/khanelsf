"""Run with Python and playwright. Default target is the offline demo only.
Pass a local King preview URL with --layout-only to check the integrated layout.
"""
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright
import argparse, os

root = Path(__file__).resolve().parent
args = argparse.ArgumentParser()
args.add_argument('--layout-only', metavar='LOCAL_URL')
opts = args.parse_args()
url = opts.layout_only or (root/'preview.html').as_uri()
if opts.layout_only and (urlparse(url).scheme not in ('http','https') or urlparse(url).hostname not in ('localhost','127.0.0.1','::1')):
    args.error('Use a local preview URL')
widths = [320,360,390,430,768,1024,1181,1280,1321,1366,1440,1451,1920]

def check_width(page):
    data=page.evaluate('''()=>({
      viewport: innerWidth, width:document.documentElement.scrollWidth,
      clipped:[...document.querySelectorAll("header button, header a")].filter(el=>{
       const r=el.getBoundingClientRect();
       return r.width && !el.closest('[aria-hidden="true"],[inert],.mega-menu-panel') && (r.left < -1 || r.right>innerWidth+1)
      }).map(el=>el.textContent.trim()||el.getAttribute('aria-label'))
    })''')
    assert data['width']<=data['viewport']+1 and not data['clipped'],data

def check_demo(p):
    click = p.click
    if p.viewport_size['width']<768:
        click('#openMobileMenuBtn')
        assert p.is_visible('#mobileDrawerContent')
        click('#closeMobileDrawerBtn')
    else:
        click('[data-mega="energy"] button')
        assert p.is_visible('#megaMenuContent')
        p.keyboard.press('Escape')
    for name,output,count in [('stage','#decisionOutputPanel',4),('matrix','#matrixOutput',4),('calc','#calcWorkbench',3)]:
        results=set()
        tabs=p.locator('[data-'+name+']')
        assert tabs.count()==count
        for tab in tabs.all():
            tab.click()
            assert tab.get_attribute('aria-selected')=='true'
            results.add(p.inner_text(output))
            check_width(p)
        assert len(results)==count, name
    for key,field,result,val in [('shed-cost','shedArea','shedCostOutput','2000'),('hall-heating','hallLength','heatingCalcOutput','55'),('steel-weight','plateQty','steelCalcOutput','3')]:
        click('[data-calc="'+key+'"]')
        before=p.inner_text('#'+result)
        p.fill('#'+field,val)
        assert p.inner_text('#'+result)!=before
    assert p.locator('#latestStreamList .stream-item').count()==5
    click('#loadMoreBtn')
    assert p.locator('#latestStreamList .stream-item').count()==10
    click('[data-filter="ساختمان و سازه"]')
    assert 0<p.locator('#latestStreamList .stream-item').count()<=5
    click('#openSearchBtn')
    p.fill('#liveSearchInput','سوله')
    assert 'سوله' in p.inner_text('#liveSearchResults')
    p.fill('#liveSearchInput','نتیجه‌ای_وجود_ندارد')
    assert 'یافت نشد' in p.inner_text('#liveSearchResults')
    p.keyboard.press('Escape')
    save='.hero-lead [data-bookmark]'
    click(save)
    assert p.get_attribute(save,'aria-pressed')=='true'
    p.reload()
    assert p.get_attribute(save,'aria-pressed')=='true'
    click(save)
    assert p.get_attribute(save,'aria-pressed')=='false'
    print('Demo interactions OK', p.viewport_size['width'])

with sync_playwright() as pw:
    browser=pw.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH') or None)
    errors=[]
    for width in widths:
        page=browser.new_page(viewport={'width':width,'height':860},reduced_motion='reduce')
        page.set_default_timeout(3500)
        page.on('pageerror',lambda err: errors.append(str(err)))
        if not opts.layout_only:
            page.route('https://**/*',lambda route:route.abort())
        page.goto(url)
        page.evaluate('document.fonts.ready')
        assert page.locator('h1').count()==1
        check_width(page)
        if not opts.layout_only and width in [390,1440]:
            check_demo(page)
        page.close()
    browser.close()
    assert not errors, errors
    print('Layout OK:', widths)
