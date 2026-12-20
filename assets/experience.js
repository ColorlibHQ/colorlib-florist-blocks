/* Progressive controls for editable core blocks. No data leaves the page until a visitor submits a form. */
(() => {
	'use strict';
	const t = window.colorlibLabels;
	if (!t || document.body.classList.contains('wp-admin')) return;
	const all = (root, selector) => Array.from(root.querySelectorAll(selector));
	const text = (root, selector) => root.querySelector(selector)?.textContent.trim() || '';
	const make = (tag, cls, value) => {
		const el = document.createElement(tag);
		if (cls) el.className = cls;
		if (value != null) el.textContent = value;
		return el;
	};
	const btn = (label, action, cls = 'cx-btn') => {
		const el = make('button', cls, label);
		el.type = 'button';
		el.onclick = action;
		return el;
	};
	function field(parent, label, type, attrs = {}) {
		const wrap = make('label','cx-field',label);
		const el = Array.isArray(type) ? make('select') : make('input');
		if (Array.isArray(type)) type.forEach((v,i) => el.add(new Option(v,String(i))));
		else el.type = type;
		Object.assign(el, attrs);
		if (type === 'checkbox') {
			wrap.className = 'cx-line-check';
			wrap.prepend(el);
		} else wrap.append(el);
		parent.append(wrap);
		return el;
	}
	function status(parent) {
		const out = make('span','cx-result');
		out.setAttribute('role','status');
		parent.append(out);
		return out;
	}
	function print(parent, target) {
		parent.append(btn(t.print, () => {
			const root = target.closest('.cl-site');
			const nodes = [document.body, root];
			target.classList.add('cx-print-target');
			nodes.forEach(n => n.classList.add('cx-print'));
			window.print();
			target.classList.remove('cx-print-target');
			nodes.forEach(n => n.classList.remove('cx-print'));
		}));
	}
	const price = el => Number((text(el,'.cx-price') || text(el,'h2,h3')).match(/\$\s*([\d,]+(?:\.\d+)?)/)?.[1]?.replaceAll(',',''));
	const usd = value => value.toLocaleString('en-US',{style:'currency',currency:'USD'});
	const name = el => text(el,'.cx-name') || text(el,'h2,h3').split(' · ')[0];
	const keyOf = el => Array.from(el.closest('.cl-site').classList).find(s => s.startsWith('cl-site-')) || '';
	const storage = (store, key, value) => {
		try {
			if (value === undefined) return JSON.parse(window[store].getItem(key));
			if (value === null) window[store].removeItem(key);
			else window[store].setItem(key,JSON.stringify(value));
		} catch { /* Private browsing may disable storage. */ }
	};
	function populate(form, data) {
		if (!data || Date.now()-data.at>600000 || !form) return;
		const { service, company, message } = form.elements;
		if (service && (!service.value || service.dataset.cxDraft===service.value)) {
			const opt = Array.from(service.options).find(o => o.text.trim()===data.title);
			if (opt) service.dataset.cxDraft=service.value=opt.value;
		}
		if (message && (!message.value || message.value===message.dataset.cxDraft)) {
			message.value = data.note || data.title;
			message.dataset.cxDraft=message.value;
		}
		if (company && (!company.value || company.dataset.cxDraft===company.value)) company.dataset.cxDraft=company.value=data.vehicle || '';
	}
	function handoff(el, build) {
		const link = el.querySelector('.wp-block-buttons a');
		if (!link) return;
		link.addEventListener('click', event => {
			const data = build();
			if (!data) { event.preventDefault(); return; }
			const url = new URL(link.href,location.href);
			if (url.origin !== location.origin) return;
			data.at = Date.now();
			if (url.hash==='#cl-contact' && document.querySelector('.cl-contact form')) {
				populate(document.querySelector('.cl-contact form'),data);
			} else {
				data.to = url.pathname+url.search;
				storage('sessionStorage',keyOf(el)+'-draft',data);
			}
		});
	}
	function photos(root) {
		const slides = all(root,'.cx-slides>figure');
		if (slides.length<2) return;
		let current=0;
		const bar=make('div','cx-controls'), counter=status(bar);
		counter.className='';
		const move = delta => {
			current=(current+delta+slides.length)%slides.length;
			slides.forEach((slide,i)=>{
				slide.hidden=i!==current;
				slide.classList.toggle('is-current',!slide.hidden);
			});
			counter.textContent=String(current+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0');
		};
		[-1,1].forEach(d=>{
			const arrow=btn(d<0?'←':'→',()=>move(d),'');
			arrow.setAttribute('aria-label',d<0?t.previous:t.next);
			if (d<0) bar.prepend(arrow); else bar.append(arrow);
		});
		bar.onkeydown=e=>{ if (['ArrowLeft','ArrowRight'].includes(e.key)) move(e.key==='ArrowRight'?1:-1); };
		let start;
		root.addEventListener('touchstart',e=>start=e.touches[0],{passive:true});
		root.addEventListener('touchend',e=>{
			const end=e.changedTouches[0];
			if (start && Math.abs(start.clientY-end.clientY)<40 && Math.abs(start.clientX-end.clientX)>65) move(start.clientX>end.clientX?1:-1);
		},{passive:true});
		root.append(bar);
		move(0);
	}
	function gallery(root) {
		if (!window.HTMLDialogElement) return;
		const list=all(root,'.cx-tile img');
		const dialog=make('dialog','cx-light'), photo=make('img'), title=make('span');
		let pos;
		function show(i) {
			pos=(i+list.length)%list.length;
			const image=list[pos];
			if(!photo.isConnected) dialog.prepend(photo);
			photo.hidden=false;
			photo.src=image.currentSrc||image.src;
			photo.alt=image.alt;
			title.textContent=image.alt || (pos+1)+' / '+list.length;
			dialog.setAttribute('aria-label',title.textContent);
		}
		photo.hidden=true;
		[[-1,t.previous,'←'],[0,t.close,'×'],[1,t.next,'→']].forEach(([d,label,s])=>{
			const action=btn(s,()=>d?show(pos+d):dialog.close(),'');
			action.setAttribute('aria-label',label);
			dialog.append(action);
		});
		dialog.append(title);
		dialog.onkeydown=e=>{ if (['ArrowLeft','ArrowRight'].includes(e.key)) show(pos+(e.key==='ArrowLeft'?-1:1)); };
		dialog.onclick=e=>{if(e.target===dialog)dialog.close();};
		document.body.append(dialog);
		list.forEach((img,i)=>{
			img.tabIndex=0;
			img.setAttribute('role','button');
			img.setAttribute('aria-label',img.alt||text(root,'h2,h3')+' '+(i+1));
			img.onclick=()=>{show(i);dialog.showModal();};
			img.onkeydown=e=>{ if (['Enter',' '].includes(e.key)){ e.preventDefault(); img.click(); } };
		});
	}
	function filter(rows,bar) {
		const category=r=>text(r,'.cx-genre')||text(r,'.cx-summary');
		const cats=[...new Set(rows.map(category))];
		const max=Math.ceil(Math.max(0,...rows.map(price).filter(Number.isFinite)));
		const q=field(bar,t.find,'search'), group=field(bar,t.filter,[t.all,...cats]);
		const range=field(bar,t.max,'range',{min:0,max,value:max,step:.5});
		const out=status(bar);
		function apply(){
			rows.forEach(r=>r.hidden=!!((+group.value && category(r)!==cats[group.value-1]) || price(r)>+range.value || !r.textContent.toLowerCase().includes(q.value.toLowerCase().trim())));
			range.parentNode.firstChild.data=t.max+' '+usd(+range.value);
			const count=rows.filter(r=>!r.hidden).length;
			out.textContent=count?count+' / '+rows.length:t.empty;
		}
		bar.oninput=apply;
		bar.append(btn(t.reset,()=>{q.value='';group.value=0;range.value=max;apply();}));
		rows.forEach(r=>handoff(r,()=>({title:name(r),note:name(r)+' · '+text(r,'.cx-price')})));
		apply();
	}
	function pick(root,rows,bar) {
		const key=keyOf(root);
		const buttons=rows.map((r,i)=>btn(name(r),()=>select(i)));
		bar.append(...buttons);
		const vehicle=['cl-site-garage','cl-site-tires','cl-site-detailing'].includes(key)?field(bar,t.vehicle,'text',{maxLength:90}):null;
		const size=key==='cl-site-tires'?field(bar,t.size,'text',{placeholder:'205/55 R16',maxLength:32}):null;
		const select=i=>rows.forEach((r,j)=>{
			r.hidden=j!==i;
			buttons[j].setAttribute('aria-pressed',String(i===j));
		});
		rows.forEach(r=>handoff(r,()=>({title:name(r),vehicle:vehicle?.value,note:[name(r),size?.value].filter(Boolean).join(' · ')})));
		select(0);
		print(bar,root);
	}
	function compare(rows,bar) {
		if (rows.length<2) return;
		const a=field(bar,t.first,rows.map(name)), b=field(bar,t.second,rows.map(name),{value:1});
		const out=status(bar);
		function update(){
			rows.forEach((r,i)=>{
				r.hidden=i!==+a.value && i!==+b.value;
				r.style.order=i===+a.value?0:1;
				a.options[i].disabled=i===+b.value;
				b.options[i].disabled=i===+a.value;
			});
			const diff=Math.abs(price(rows[a.value])-price(rows[b.value]));
			out.textContent=Number.isFinite(diff)?t.difference+' '+usd(diff):'';
		}
		rows.forEach(r=>handoff(r,()=>({title:name(r)})));
		bar.onchange=update;
		update();
	}
	function estimate(root,rows,bar) {
		const monthly=root.classList.contains('cx-repeat');
		const freq=monthly?field(bar,t.deliveries,'number',{value:1,min:1,max:31}):null;
		const qty=rows.map(r=>field(r.querySelector('.cx-spec')||r,t.quantity+' · '+name(r),'number',{value:0,min:0,max:999}));
		const total=make('div','cx-bar');
		if(!monthly)bar.hidden=true;
		const out=status(total);
		function update() {
			const amount=qty.reduce((sum,q,i)=>sum+price(rows[i])*Number(q.value),0)*(freq?Number(freq.value):1);
			const valid=Number.isFinite(amount) && qty.every(q=>q.validity.valid) && (!freq || (freq.value && freq.validity.valid));
			out.textContent=valid?(monthly?t.monthly:t.total)+' '+usd(amount):t.check;
			return valid;
		}
		total.append(btn(t.reset,()=>{qty.forEach(q=>q.value=0);if(freq)freq.value=1;update();}));
		print(total,root);
		total.append(make('small','',t.cost));
		root.querySelector(':scope>.wp-block-buttons')?.before(total);
		root.addEventListener('input',update);
		handoff(root,()=>{
			if(!update()){root.querySelector('input:invalid')?.reportValidity();return null;}
			const summary=qty.map((q,i)=>+q.value?name(rows[i])+' × '+q.value:'').filter(Boolean);
			if(freq)summary.push(t.deliveries+' '+freq.value);
			summary.push(out.textContent);
			return {title:name(rows[qty.findIndex(q=>+q.value)]||rows[0]),note:summary.join('\n')};
		});
		update();
	}
	function checklist(root,rows,bar) {
		const out=status(bar);
		const checks=rows.map(r=>{
			const label=make('label','cx-line-check'),input=make('input'),h=r.querySelector('h2,h3');
			input.type='checkbox';
			label.append(input,...h.childNodes);
			h.append(label);
			return input;
		});
		const update=()=>out.textContent=checks.filter(q=>q.checked).length+' / '+rows.length+' '+t.done;
		if(keyOf(root)==='cl-site-plumber'){
			handoff(root,()=>({title:'',note:rows.filter((r,i)=>checks[i].checked).map(name).join(', ') || text(root,'h1,h2')}));
		}
		root.onchange=update;
		bar.append(btn(t.reset,()=>{checks.forEach(q=>q.checked=false);update();}));
		print(bar,root);
		update();
	}
	function portions(text, servings) {
		const match=text.replace(/^Half a /,'0.5 ').match(/^([\d.]+)\s+(.+)$/);
		return match ? [match[2],Number(match[1])*servings/2] : [text,null];
	}
	const format=([item,n])=>(n===null?'':n+' ')+item;
	function meal(root,rows,bar) {
		const key='cl-meals-'+location.pathname+location.search;
		const saved=storage('localStorage',key)||{};
		const servings=field(bar,t.servings,Array.from({length:10},(_,i)=>i+1),{value:saved.count??1});
		const box=make('div','cx-list');
		root.append(box);
		const chosen=rows.map(r=>field(r.querySelector('.cx-spec'),t.add,'checkbox',{checked:!!saved.dishes?.includes(name(r))}));
		let done=new Set(Array.isArray(saved.done)?saved.done:[]);
		const lines=rows.map(r=>all(r,'.cx-ingredient').map(el=>[el,el.textContent]));
		function save(){
			storage('localStorage',key,{count:servings.value,dishes:rows.filter((r,i)=>chosen[i].checked).map(name),done:[...done]});
		}
		function update(){
			const list=new Map();
			box.replaceChildren(make('h2','',t.shopping));
			lines.forEach((set,i)=>set.forEach(([el,source])=>{
				const pair=portions(source,+servings.value+1);
				el.textContent=format(pair);
				if(!chosen[i].checked)return;
				const [item,n]=pair;
				list.set(item,n===null?null:(list.get(item)||0)+n);
			}));
			if(!list.size)box.append(make('p','',t.choose));
			done=new Set([...done].filter(item=>list.has(item)));
			list.forEach((n,item)=>{
				const check=field(box,format([item,n]),'checkbox',{checked:done.has(item)});
				check.onchange=()=>{if(check.checked)done.add(item);else done.delete(item);save();};
			});
			save();
		}
		chosen.forEach(c=>c.onchange=update);
		servings.onchange=update;
		bar.append(btn(t.reset,()=>{chosen.forEach(c=>c.checked=false);servings.value=1;done.clear();update();}));
		print(bar,root);
		update();
	}
	function dish(root){
		const bar=make('div','cx-bar');
		const heading=root.querySelector('.cx-method .cl-label + :is(h3,h4)');
		if(!heading)return;
		heading.textContent=t.ingredients;
		heading.before(bar);
		const servings=field(bar,t.servings,Array.from({length:10},(_,i)=>i+1),{value:1});
		const rows=all(root,'.cx-ingredient').map(el=>[el,el.textContent]);
		servings.onchange=()=>rows.forEach(([el,source])=>el.textContent=format(portions(source,+servings.value+1)));
		print(bar,root);
	}
	function focusProduct(root,choice) {
		const key=keyOf(root);
		const type=key==='cl-site-kitchen'?'.cx-dish':'.cx-option';
		const row=all(document,'.cl-site.'+key+' '+type).find(el=>name(el)===choice);
		if(!row)return;
		const search=row.closest('.cx-tool')?.querySelector('input[type=search]');
		if(search){
			const filter=row.closest('.cx-filter');
			filter.querySelector('.cx-btn').click();
			search.value=choice;
			search.dispatchEvent(new Event('input',{bubbles:true}));
		}
		const compare=row.closest('.cx-compare');
		if(compare) {
			const [first,second]=all(compare,'select');
			const i=all(compare,'.cx-option').indexOf(row);
			if(+second.value===i) second.value=first.value;
			first.value=i;
			first.dispatchEvent(new Event('change',{bubbles:true}));
		}
		if(type==='.cx-dish')setTimeout(()=>row.scrollIntoView({block:'start'}),70);
		storage('sessionStorage',key+'-item',null);
	}
	for(const root of document.querySelectorAll('.cl-site')) {
		if(root.closest('[inert]'))continue;
		all(root,'.cx-plan').forEach(el=>handoff(el,()=>({title:name(el)})));
		const stock=all(root,'.cx-stock');
		if(stock.length) {
			const genres=[...new Set(stock.map(el=>text(el,'.cx-genre')))];
			if (['cl-site-books','cl-site-florist','cl-site-plants'].includes(keyOf(root))) {
				const bar=make('div','cx-bar');
				const buttons=[t.all,...genres].map((g,i)=>btn(g,()=>{
					stock.forEach(el=>el.hidden=i>0 && text(el,'.cx-genre')!==g);
					buttons.forEach((b,j)=>b.setAttribute('aria-pressed',String(i===j)));
				}));
				bar.append(...buttons);
				root.querySelector('.cx-goods').before(bar);
				buttons[0].click();
			}
			stock.forEach(el=>{
				const a=el.querySelector('a');
				if (!a) return;
				a.addEventListener('click',()=>{
					storage('sessionStorage',keyOf(root)+'-item',name(el));
					if(document.querySelector('.cx-tool')) focusProduct(root,name(el));
				});
			});
		}
		const form=root.querySelector('.cl-form form');
		if(root.classList.contains('cl-contact') && form){
			const key=keyOf(root)+'-draft',draft=storage('sessionStorage',key);
			if(draft?.to===location.pathname+location.search) {
				populate(form,draft);
				storage('sessionStorage',key,null);
			}
		}
		all(root,'.cx-hero').forEach(photos);
		all(root,'.cx-pics').forEach(gallery);
		all(root,'.cx-dish').forEach(dish);
		for(const block of all(root,'.cx-tool,.cl-guide-body')) {
			const rows=all(block,'.cx-option,.cl-line');
			if(!rows.length)continue;
			const bar=make('div','cx-bar');
			(block.querySelector('.cx-options')||rows[0]).before(bar);
			if(block.classList.contains('cx-filter')) filter(rows,bar);
			else if(block.classList.contains('cx-pick')) pick(block,rows,bar);
			else if(block.classList.contains('cx-compare')) compare(rows,bar);
			else if(block.classList.contains('cx-meal')) meal(block,rows,bar);
			else if(rows.every(r=>Number.isFinite(price(r)))) estimate(block,rows,bar);
			else if(block.classList.contains('cl-guide-body')) checklist(block,rows,bar);
		}
		const choice=storage('sessionStorage',keyOf(root)+'-item');
		if(choice && root.matches('.cl-tool,.cl-catalog'))focusProduct(root,choice);
	}
})();
