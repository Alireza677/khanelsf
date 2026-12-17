import json
from pathlib import Path
ROOT = Path(__file__).resolve().parent
AUDIT = ROOT.parent

def results(folder, profile=True):
    return {(r['editor'],r['blocks'],r['mode']):r for p in folder.glob('result-*.json') if (r:=json.loads(p.read_text(encoding='utf-8'))) and bool(r.get('instrumented'))==profile}

def metric(r, suffix, field='outermost_ms'):
    if not r.get('instrumented'): return None
    values=[v.get(field) for k,v in r['metrics'].items() if k.endswith(suffix)]
    return None if None in values else sum(values)

def row(r):
    return {**{k:r.get(k) for k in ['total_http_ms','query_count','query_ms','request_json_bytes','response_json_bytes','html_bytes','snapshot_bytes','peak_memory_bytes','new_revisions','persisted_content_sha256']}, 'dehydration_ms':metric(r,'HasState::dehydrateState'), 'render_ms':metric(r,'HandleComponents::render'),'definitions':metric(r,'TemplateResource::blockDefinitions','count'),'get_block':metric(r,'BlockBuilder::getBlock','count'),'native_builder_containers':metric(r,'Filament\\Forms\\Components\\Builder::getChildComponentContainers','count'),'prototype_clones':metric(r,'BlockSchemaPrototype::getClone','count'),'normalizers':sum(v['count'] for k,v in (r['metrics'] if isinstance(r['metrics'],dict) else {}).items() if 'DataNormalizer::normalize' in k)}

original=results(AUDIT)
historical=results(AUDIT/'phase1'/'after')
before=results(ROOT/'phase1')
a=results(ROOT/'final-2a')
b=results(ROOT/'final-2b')
plain=results(ROOT/'final-plain',False)
comparisons=[]
for key,after in sorted(b.items()):
    assert not after['error_bag'], key
    assert after['new_revisions']==(0 if key[2]=='unchanged' else 1),key
    if key[0]=='template': assert row(after)['definitions']==1,key
    record={'scenario':list(key),'phase2':row(after)}
    for label, collection in [('original',original),('phase1_historical',historical),('phase1_fresh',before),('phase2a',a),('phase2_plain',plain)]:
        if key in collection:
            old=collection[key]
            assert old['fixture_sha256']==after['fixture_sha256']
            if old.get('persisted_content_sha256'): assert old['persisted_content_sha256']==after['persisted_content_sha256'],(key,label)
            record[label]=row(old)
            record['save_reduction_vs_'+label+'_percent']=100*(1-after['total_http_ms']/old['total_http_ms'])
    comparisons.append(record)
(ROOT/'comparison.json').write_text(json.dumps(comparisons,indent=2),encoding='utf-8')
lines=['# Phase 2 measurements','', '| Editor / blocks / mode | Original ms | Phase 1 historical ms | Phase 1 fresh ms | 2A ms | Phase 2 ms | Dehydrate ms | Render ms | Request B | Response B | Peak MiB |','|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|']
for c in comparisons:
    r=c['phase2']; values=[' / '.join(map(str,c['scenario']))]+[f"{c[label]['total_http_ms']:.2f}" if label in c else '-' for label in ['original','phase1_historical','phase1_fresh','phase2a']]+[f"{r[k]:.2f}" for k in ['total_http_ms','dehydration_ms','render_ms']]+[str(r[k]) for k in ['request_json_bytes','response_json_bytes']]+[f"{r['peak_memory_bytes']/1048576:.0f}"]
    lines.append('| '+' | '.join(values)+' |')
(ROOT/'comparison.md').write_text('\n'.join(lines)+'\n',encoding='utf-8')
print('\n'.join(lines))
print('COUNTS')
for key in [('template',6,'unchanged'),('template',12,'unchanged')]:
 for label,coll in [('phase1 fresh',before),('2A',a),('2B',b),('plain',plain)]:
  r=coll[key]; print(label,key,row(r))
