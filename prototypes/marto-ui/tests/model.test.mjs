import test from 'node:test';
import assert from 'node:assert/strict';
import {products,total,cashToCents,validateSale} from '../dist/model.mjs';
test('checkout uses exact centavo totals',()=>{assert.equal(total([{...products[0],qty:1},{...products[1],qty:1},{...products[2],qty:2}]),9900);assert.equal(cashToCents('100.25'),10025);});
test('invalid cash, underpayment and empty carts cannot complete',()=>{for(const v of ['-1','abc','1.001','','Infinity','1e3'])assert.equal(cashToCents(v),null);const cart=[{...products[0],qty:1}],stock={[products[0].id]:2};assert.ok(validateSale(cart,stock,{method:'Cash',amount:3400}));assert.equal(validateSale(cart,stock,{method:'Cash',amount:3500}),null);assert.ok(validateSale([],stock,{method:'Cash',amount:3500}));});
test('held baskets cannot bypass reduced stock',()=>{assert.ok(validateSale([{...products[0],qty:3}],{[products[0].id]:2},{method:'Cash',amount:100000}));});
test('online mock checkout requires a reference and confirmation',()=>{const cart=[{...products[0],qty:1}],stock={[products[0].id]:3};assert.ok(validateSale(cart,stock,{method:'GCash',reference:'',confirmed:true}));assert.ok(validateSale(cart,stock,{method:'GCash',reference:'DEMO-123',confirmed:false}));assert.equal(validateSale(cart,stock,{method:'GCash',reference:'DEMO-123',confirmed:true}),null);});
