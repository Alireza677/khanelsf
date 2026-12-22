from pathlib import Path
from playwright.sync_api import sync_playwright
import json

root=Path(__file__).resolve().parents[3]
out=root/'output/editorial-industrial'
widths=[360,390,430,768,1024,1280,1440,1920]
base='http://127.0.0.1:8786'
results=[]
with sync_playwright() as pw:
    browser=pw.chromium.launch()
    for width in widths:
        page=browser.new_page(viewport={'width':width,'height':900},reduced_motion='reduce')
        errors=[];page.on('pageerror',lambda error: errors.append(str(error)))
        page.goto(base+'/fixture-24.html');page.evaluate('document.fonts.ready')
        assert page.locator('h1').count()==1
        assert page.locator('header.site-header').count()==1
        assert page.locator('footer.site-footer').count()==1
        dimensions=page.evaluate('''()=>({viewport:innerWidth,document:document.documentElement.scrollWidth,offenders:[...document.querySelectorAll('header a,header button')].filter(e=>{let r=e.getBoundingClientRect();return r.width>0&&(r.left < -1||r.right>innerWidth+1)}).map(e=>e.textContent)})''')
        assert dimensions['document']<=width+1,dimensions
        assert not dimensions['offenders'],dimensions
        page.screenshot(path=str(out/f'king-{width}.png'),full_page=True)
        if width in [390,1440]:page.screenshot(path=str(out/f'king-top-{width}.png'))
        results.append({'width':width,'layout':'pass','dimensions':dimensions})
        if width in [390,1440]:
            page.locator('#openSearchBtn').click();page.locator('[data-search-input]').fill('سوله')
            page.locator('[data-search-results] .stream-item').first.wait_for()
            assert 'سوله' in page.locator('[data-search-results]').inner_text()
            page.keyboard.press('Escape');page.locator('#ei-search').wait_for(state='hidden')
            save=page.locator('.hero-lead [data-bookmark]');save.click();assert save.get_attribute('aria-pressed')=='true'
            page.reload();assert page.locator('.hero-lead [data-bookmark]').get_attribute('aria-pressed')=='true'
            page.locator('.hero-lead [data-bookmark]').click()
            assert page.locator('[data-latest] .stream-item').count()==5
            page.locator('[data-load-more]').click()
            page.wait_for_function("document.querySelectorAll('[data-latest] .stream-item').length===10")
            page.locator('[data-filter="1"]').click()
            page.wait_for_function("document.querySelector('[data-stream-status]').textContent===''")
            assert 0<page.locator('[data-latest] .stream-item').count()<=5
            for group in page.locator('[data-tabs]').all():
                tabs=group.locator('[data-tab]')
                for tab in tabs.all():
                    tab.click();assert tab.get_attribute('aria-selected')=='true'
                    panel=page.locator('#'+tab.get_attribute('aria-controls'));assert panel.is_visible()
            page.locator('[data-calc-tool="shed"]').click()
            fields=page.locator('[data-calculator="shed"] input')
            fields.nth(0).fill('۱۰۰۰');fields.nth(1).fill('38');fields.nth(2).fill('65000');fields.nth(3).fill('۲۰۰۰۰۰۰')
            assert 'تومان' in page.locator('[data-calculator="shed"] output').inner_text()
            fields.nth(0).fill('');assert page.locator('[data-calculator="shed"] output').get_attribute('data-invalid')=='true'
            if width<1181:
                page.locator('#openMobileMenuBtn').click();assert page.locator('#ei-menu').is_visible();page.keyboard.press('Escape')
            else:
                page.locator('.primary-nav summary').first.click();assert page.locator('.primary-nav details[open]').count()==1;page.keyboard.press('Escape')
            results[-1]['interactions']='pass'
        assert not errors,errors
        page.close()
    for count in [0,1,3,8]:
        page=browser.new_page(viewport={'width':390,'height':900})
        page.goto(base+f'/fixture-{count}.html')
        assert page.locator('h1').count()==1
        assert page.evaluate('document.documentElement.scrollWidth')<=391
        results.append({'articles':count,'sparse_layout':'pass'})
        page.close()
    # Original reference with its supplied responsive fixes; offline image placeholders.
    for width in widths:
        page=browser.new_page(viewport={'width':width,'height':900})
        page.route('https://**/*',lambda route:route.abort())
        page.goto(base+'/shiften-v2/reference/gemini-v2.html')
        page.add_style_tag(url=base+'/shiften-v2/assets/layout-fixes.css')
        page.evaluate('document.fonts.ready')
        page.screenshot(path=str(out/f'reference-{width}.png'),full_page=True)
        if width in [390,1440]:page.screenshot(path=str(out/f'reference-top-{width}.png'))
        page.close()
    browser.close()
(out/'browser-results.json').write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(results,ensure_ascii=False))
