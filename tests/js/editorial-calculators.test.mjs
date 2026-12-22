import test from 'node:test';
import assert from 'node:assert/strict';
import { number, calculate } from '../../resources/js/editorial-calculators.mjs';

test('Persian, Arabic and Latin decimals and units', () => {
    assert.equal(number('۱۲۳٫۵'),123.5);
    assert.equal(number('١٢٣.٥'),123.5);
    assert.equal(number('1٬234.5'),1234.5);
    assert.equal(number(' 12,5 '),12.5);
});
test('Blank, malformed, overflow, negative and out of range values fail', () => {
    for (const invalid of ['',null,' ','NaN','Infinity','1e9','1.2.3','-1','۱۲abc','<script>','1 2']) assert.equal(number(invalid),null);
    assert.equal(number('0',1),null);
    assert.equal(number('101',1,100),null);
    assert.equal(number('1.5',1,10,true),null);
});
test('Shed, heating and steel return dimensionally correct values', () => {
    assert.equal(calculate('shed',['۱۰۰۰','38','65000','4200000']),6670000000);
    assert.equal(calculate('heating',['50','20','8','20','0.5']),80);
    assert.equal(calculate('steel',['2000','1000','10','2','7850']),314);
    assert.equal(calculate('steel',['2000','1000','10','2.1','7850']),null);
    assert.equal(calculate('heating',['50','20','8','20','']),null);
    assert.equal(calculate('shed',['1000']),null);
    assert.equal(calculate('unknown',[]),null);
});
