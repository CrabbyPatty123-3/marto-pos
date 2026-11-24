export const products = [
  {id:'BEV-001',name:'Coca-Cola Original',size:'330 mL · can',category:'Drinks',price:3500,stock:32,color:'#A95440',label:'Coca-Cola',kind:'can'},
  {id:'SNK-001',name:'Piattos Cheese',size:'40 g · pack',category:'Snacks',price:3000,stock:24,color:'#B67F3B',label:'Piattos',kind:'bag'},
  {id:'PAN-001',name:'Lucky Me! Pancit Canton',size:'60 g · original',category:'Pantry',price:1700,stock:48,color:'#D5B84E',label:'Lucky Me!',kind:'bag'},
  {id:'BEV-002',name:'Summit Drinking Water',size:'500 mL · bottle',category:'Drinks',price:1800,stock:40,color:'#5F8394',label:'SUMMIT',kind:'bottle'},
  {id:'BEV-003',name:'C2 Green Tea',size:'500 mL · apple',category:'Drinks',price:3200,stock:18,color:'#84975D',label:'C2',kind:'bottle'},
  {id:'SNK-002',name:'SkyFlakes Crackers',size:'25 g · pack',category:'Snacks',price:900,stock:36,color:'#6C8596',label:'SkyFlakes',kind:'bag'},
  {id:'BEV-004',name:'Kopiko 3-in-1 Brown',size:'27.5 g · sachet',category:'Drinks',price:1000,stock:60,color:'#7B5140',label:'KOPIKO',kind:'bag'},
  {id:'SNK-003',name:'Oishi Prawn Crackers',size:'60 g · pack',category:'Snacks',price:2500,stock:20,color:'#B85F48',label:'Oishi',kind:'bag'},
  {id:'PAN-002',name:'Century Tuna Flakes',size:'155 g · in oil',category:'Pantry',price:4200,stock:16,color:'#BA9651',label:'CENTURY',kind:'tin'},
  {id:'PAN-003',name:'Gardenia Classic Bread',size:'400 g · loaf',category:'Pantry',price:8800,stock:8,color:'#798D98',label:'Gardenia',kind:'bread'},
  {id:'ESS-001',name:'Safeguard Pure White',size:'60 g · bar',category:'Essentials',price:2500,stock:15,color:'#719A8D',label:'Safeguard',kind:'box'},
  {id:'ESS-002',name:'Tissue Pocket Pack',size:'10 pulls · 3-ply',category:'Essentials',price:1200,stock:0,color:'#AB9980',label:'everyday',kind:'box'}
];
export const total = cart => cart.reduce((sum,item)=>sum+item.price*item.qty,0);
export const money = cents => new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(cents/100);
export function cashToCents(value){
  if(!/^\d+(\.\d{0,2})?$/.test(String(value))) return null;
  const cents=Math.round(Number(value)*100);
  return Number.isSafeInteger(cents) && cents<=100000000 ? cents : null;
}
export function validateSale(cart,stock,payment){
  if(!cart.length) return 'Add an item to start a sale.';
  if(cart.some(i=>!Number.isInteger(i.qty)||i.qty<1||i.qty>stock[i.id])) return 'An item exceeds available stock. Adjust the quantity.';
  if(payment.method==='Cash' && (payment.amount===null||payment.amount<total(cart))) return 'Enter enough cash to cover the total.';
  if(payment.method!=='Cash' && (!payment.confirmed||!payment.reference.trim())) return 'Add a sample reference and confirm the mock payment.';
  return null;
}
