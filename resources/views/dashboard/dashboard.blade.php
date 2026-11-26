@extends('layouts.app')
@section('title', 'Dashboard')
@php
$hour=now()->hour; $greeting=$hour<12?'Good morning':($hour<18?'Good afternoon':'Good evening'); $firstName=explode(' ',Auth::user()->name)[0]; $fmt=fn($n)=>'€'.number_format($n,2);
[$whole,$cents]=explode('.',number_format($totalPortfolioValue,2)); $totalCost=(float)$holdings->sum('total_invested'); $gainPct=$totalCost>0?($unrealizedGain/$totalCost)*100:null;
$top=$holdings->map(function($h){$value=$h->shares_owned*($h->asset->share_price??0);$pct=$h->total_invested>0?(($value-$h->total_invested)/$h->total_invested)*100:null;return ['h'=>$h,'value'=>$value,'pct'=>$pct];})->sortByDesc('value')->take(4)->values();
$holdingsTotal=(float)$holdings->sum(fn($h)=>$h->shares_owned*($h->asset->share_price??0));
$history=collect($performanceHistory??[])->map(fn($p)=>['d'=>$p['date'],'v'=>(float)$p['value']])->values();
@endphp
@push('styles')
<style>
.dash{--line:rgba(255,255,255,.075)}.dash .num{font-variant-numeric:tabular-nums}.dash .eyebrow{font-size:.68rem;text-transform:uppercase;letter-spacing:.14em;color:var(--slate);font-weight:600}
.d-hero{position:relative;display:grid;grid-template-columns:1.4fr 1fr;gap:56px;padding:8px 0 40px;border-bottom:1px solid var(--line);overflow:hidden}.d-hero:after{content:"";position:absolute;width:230px;height:230px;right:-120px;top:-160px;border:1px solid rgba(198,161,91,.17);border-radius:50%;box-shadow:0 0 0 28px rgba(198,161,91,.025),0 0 0 58px rgba(198,161,91,.018);pointer-events:none}
.d-greet{font-size:.82rem;color:var(--slate);margin-bottom:22px}.d-total{font-size:clamp(2.4rem,6vw,3.8rem);font-weight:300;letter-spacing:-.04em;line-height:1.05;margin:10px 0 14px;text-shadow:0 0 34px rgba(198,161,91,.13)}.d-total .cents{font-size:.45em;color:var(--slate);font-weight:400}.d-delta{font-size:.92rem;font-weight:600;display:flex;gap:10px;align-items:center;flex-wrap:wrap}.d-metrics{display:grid;grid-template-columns:1fr 1fr;gap:28px 32px;align-content:center;position:relative;z-index:1}.d-metric{transition:transform .25s}.d-metric:hover{transform:translateY(-3px)}.d-metric .v{font-size:1.2rem;font-weight:600;margin-top:6px}.d-metric .sub{font-size:.76rem;color:var(--slate);margin-top:2px}
.d-section{padding-top:36px}.d-head{display:flex;justify-content:space-between;align-items:baseline;gap:16px;flex-wrap:wrap;margin-bottom:20px}.d-head h2{font-size:.95rem;font-weight:700;margin:0}.d-head .lede{font-size:.82rem;color:var(--slate);margin-top:4px}.d-link{font-size:.8rem;color:var(--gold);font-weight:600;display:inline-flex;align-items:center;gap:5px;transition:gap .2s}.d-link:hover{gap:9px}.range{display:inline-flex;gap:20px}.range button{background:none;border:0;color:var(--slate);font-weight:700;font-size:.8rem;cursor:pointer;padding:6px 0;border-bottom:2px solid transparent;font-family:inherit}.range button.active{color:var(--gold);border-bottom-color:var(--gold)}
.chart-wrap{position:relative}#dashChart{width:100%;height:260px;display:block;overflow:visible}.chart-line{stroke-dasharray:100;stroke-dashoffset:100;animation:draw 1.4s cubic-bezier(.2,.7,.2,1) forwards;filter:drop-shadow(0 0 5px rgba(198,161,91,.35))}.chart-area{opacity:0;animation:fade .8s .25s forwards}.tip{position:absolute;top:0;pointer-events:none;background:var(--midnight);border:1px solid var(--gold-border);padding:8px 10px;font-size:.76rem;border-radius:6px;display:none;white-space:nowrap;transform:translateX(-50%)}.chart-foot{display:flex;justify-content:space-between;gap:16px;font-size:.78rem;color:var(--slate);margin-top:12px;flex-wrap:wrap}.note{font-size:.76rem;color:var(--slate);margin-top:14px;max-width:70ch}
.d-cols{display:grid;grid-template-columns:1.4fr 1fr;gap:56px}.h-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:center;padding:16px 0;border-top:1px solid var(--line);transition:padding .2s,background .2s}.h-row:last-child{border-bottom:1px solid var(--line)}a.h-row:hover{padding-left:8px;background:rgba(255,255,255,.018)}.h-title{font-weight:700;font-size:.9rem}.h-sub{font-size:.76rem;color:var(--slate);margin-top:3px}.h-val{text-align:right;font-weight:700}.rank{color:var(--gold);font-size:.72rem;letter-spacing:.08em;margin-right:10px}.kv{display:flex;justify-content:space-between;align-items:baseline;padding:14px 0;border-top:1px solid var(--line)}.kv:last-of-type{border-bottom:1px solid var(--line)}.kv .k{font-size:.84rem;color:var(--slate)}.kv .v{font-weight:700}.market{margin-top:36px;padding:20px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}.market p{font-size:.82rem;color:var(--slate);line-height:1.6;margin:8px 0 14px}.empty{padding:36px 0;color:var(--slate);font-size:.88rem;border-top:1px solid var(--line);border-bottom:1px solid var(--line);text-align:center}.empty strong{display:block;color:var(--ivory);font-size:.95rem;margin-bottom:6px}
@keyframes draw{to{stroke-dashoffset:0}}@keyframes fade{to{opacity:1}}@keyframes reveal{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}.dash [data-reveal]{animation:reveal .65s both}.dash [data-reveal="2"]{animation-delay:.1s}.dash [data-reveal="3"]{animation-delay:.2s}
@media(max-width:980px){.d-hero,.d-cols{grid-template-columns:1fr;gap:32px}}@media(max-width:680px){#dashChart{height:210px}.d-metrics{gap:22px 20px}.d-hero{padding-bottom:30px}.d-section{padding-top:30px}}@media(prefers-reduced-motion:reduce){.dash *{animation:none!important;transition:none!important}.chart-line{stroke-dashoffset:0}.chart-area{opacity:1}}
</style>
@endpush
@section('content')
<div class="dash">
    <section class="d-hero" data-reveal>
        <div><div class="d-greet">{{ $greeting }}, {{ $firstName }} <span style="color:var(--gold)">✦</span></div><div class="eyebrow">Your capital at a glance</div><div class="d-total num">€{{ $whole }}<span class="cents">.{{ $cents }}</span></div>
            <div class="d-delta"><span class="{{ $unrealizedGain>=0?'d-gain':'d-loss' }} num">{{ $unrealizedGain>=0?'+':'−' }}{{ $fmt(abs($unrealizedGain)) }} @if($gainPct!==null) ({{ $unrealizedGain>=0?'+':'−' }}{{ number_format(abs($gainPct),2) }}%) @endif</span><span class="muted" style="font-weight:500">unrealised gain</span></div>
        </div>
        <div class="d-metrics">
            <div class="d-metric"><div class="eyebrow">Invested</div><div class="v num" data-scramble>{{ $fmt($investedValue) }}</div><div class="sub">Capital in positions</div></div>
            <div class="d-metric"><div class="eyebrow">Available cash</div><div class="v num" data-scramble>{{ $fmt($availableCash) }}</div><div class="sub">Ready to deploy</div></div>
            <div class="d-metric"><div class="eyebrow">Income received</div><div class="v num" data-scramble>{{ $fmt($incomeReceived) }}</div><div class="sub">{{ now()->year }} total</div></div>
            <div class="d-metric"><div class="eyebrow">Portfolio yield</div><div class="v num" data-scramble>{{ number_format($portfolioYield,1) }}%</div><div class="sub">Current yield</div></div>
        </div>
    </section>
    <section class="d-section" data-reveal="2">
        <div class="d-head"><div><h2>Performance</h2><div class="lede">Follow the value of your portfolio over time.</div></div>@if($history->count()>=2)<div class="range" id="dashRange"><button type="button" data-range="1m">1M</button><button type="button" data-range="6m">6M</button><button type="button" class="active" data-range="1y">1Y</button><button type="button" data-range="all">ALL</button></div>@endif</div>
        @if($history->count()>=2)
            <div class="chart-wrap"><svg id="dashChart" preserveAspectRatio="none" role="img" aria-label="Portfolio value over time"></svg><div class="tip" id="dashTip"></div></div><div class="chart-foot"><span id="dashPeriod"></span><span id="dashChange" class="num"></span></div>
            <div class="note">Portfolio value includes deposits and withdrawals made during the selected period. Past performance does not predict future results.</div>
        @else
            <div class="empty"><strong>Your performance story starts here</strong>Historical valuations will appear here once recorded. No estimated figures are displayed.</div>
        @endif
    </section>
    <section class="d-section d-cols" data-reveal="3">
        <div><div class="d-head"><div><h2>Top holdings</h2><div class="lede">Your largest positions by current value.</div></div><a href="/portfolio#holdings" class="d-link">View all →</a></div><div class="h-list">
            @forelse($top as $i=>$t) @php $asset=$t['h']->asset; @endphp
                <a class="h-row" href="/asset/{{ $asset->id??'' }}"><div><div class="h-title"><span class="rank">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span>{{ $asset->title??'Unknown asset' }}</div><div class="h-sub">{{ $asset->category??'Asset' }} @if($holdingsTotal>0) · {{ number_format(($t['value']/$holdingsTotal)*100,1) }}% of invested @endif @if($t['pct']!==null) · <span class="{{ $t['pct']>=0?'positive':'negative' }}">{{ $t['pct']>=0?'+':'−' }}{{ number_format(abs($t['pct']),1) }}%</span>@endif</div></div><div class="h-val num" data-scramble>{{ $fmt($t['value']) }}</div></a>
            @empty <div class="empty"><strong>Nothing invested yet</strong>Your first position is waiting to be made.<div style="margin-top:12px"><a class="d-link" href="{{ route('market') }}">Explore the market →</a></div></div> @endforelse
        </div></div>
        <div><div class="d-head"><div><h2>Income</h2><div class="lede">Cash generated by your investments.</div></div><a href="/income#cashflow" class="d-link">Details →</a></div>
            <div class="kv"><span class="k">This month</span><span class="v num" data-scramble>{{ $fmt($thisMonthIncome) }}</span></div><div class="kv"><span class="k">{{ now()->year }} total</span><span class="v num" data-scramble>{{ $fmt($incomeReceived) }}</span></div>
            <div class="market"><div class="eyebrow">Market opportunities <span style="color:var(--gold)">· {{ $activeOpportunitiesCount }}</span></div><p>{{ $activeOpportunitiesCount }} new {{ Str::plural('opportunity',$activeOpportunitiesCount) }} and {{ $secondaryPositionsCount }} {{ Str::plural('position',$secondaryPositionsCount) }} on the secondary market. </p><a href="{{ route('market') }}" class="d-link">Explore market →</a></div>
        </div>
    </section>
</div>
@endsection
@push('scripts')
<script>
(()=>{
 const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
 if(!reduced) document.querySelectorAll('[data-scramble]').forEach((el,n)=>{const target=el.textContent.trim(),slots=[...target].map((c,i)=>/\d/.test(c)?i:-1).filter(i=>i>=0),start=performance.now()+n*55,duration=720;function spin(now){if(now<start){requestAnimationFrame(spin);return}const p=Math.min(1,(now-start)/duration),locked=Math.floor(p*slots.length),out=[...target];slots.forEach((pos,i)=>{if(i>=locked)out[pos]=Math.floor(Math.random()*10)});el.textContent=out.join('');if(p<1)requestAnimationFrame(spin);else el.textContent=target}requestAnimationFrame(spin)});
 const data=@json($history),svg=document.getElementById('dashChart'); if(!svg||data.length<2)return;
 const tip=document.getElementById('dashTip'),eur=n=>'€'+Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2}),days={'1m':30,'6m':182,'1y':365,'all':null};
 function draw(range){const end=new Date(data[data.length-1].d),cut=new Date(end);if(days[range])cut.setDate(cut.getDate()-days[range]);const s=days[range]?data.filter(p=>new Date(p.d)>=cut):data,period=document.getElementById('dashPeriod'),change=document.getElementById('dashChange');if(s.length<2){svg.innerHTML='';period.textContent='Not enough history for this period.';change.textContent='';return}
 const first=s[0].v,last=s[s.length-1].v,diff=last-first,pct=first>0?diff/first*100:0,W=800,H=250,pad=12,min=Math.min(...s.map(p=>p.v)),max=Math.max(...s.map(p=>p.v)),span=max-min||1,x=i=>i/(s.length-1)*W,y=v=>H-pad-(v-min)/span*(H-pad*2),pts=s.map((p,i)=>[x(i),y(p.v)]),line=pts.map((p,i)=>(i?'L':'M')+p[0].toFixed(1)+' '+p[1].toFixed(1)).join(' '),area=line+` L ${W} ${H} L 0 ${H} Z`;
 period.textContent=s[0].d+' → '+s[s.length-1].d;change.textContent=(diff>=0?'+':'−')+eur(Math.abs(diff))+' ('+(diff>=0?'+':'−')+Math.abs(pct).toFixed(2)+'%)';change.style.color=diff>=0?'var(--green)':'var(--red)';svg.setAttribute('viewBox',`0 0 ${W} ${H}`);
 svg.innerHTML=`<defs><linearGradient id="chartGoldFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#C6A15B" stop-opacity=".25"/><stop offset="100%" stop-color="#C6A15B" stop-opacity="0"/></linearGradient></defs><path d="M0 ${H*.25}H${W} M0 ${H*.5}H${W} M0 ${H*.75}H${W}" stroke="rgba(255,255,255,.055)" fill="none"/><path class="chart-area" d="${area}" fill="url(#chartGoldFill)"/><path class="chart-line" pathLength="100" d="${line}" fill="none" stroke="#C6A15B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/><line id="dashGuide" y1="0" y2="${H}" stroke="rgba(245,242,234,.28)" stroke-dasharray="3 5" style="display:none"/><circle id="dashDot" r="5" fill="#F3D69A" stroke="#101722" stroke-width="3" cx="${pts[pts.length-1][0]}" cy="${pts[pts.length-1][1]}"/>`;
 const inspect=e=>{const pt=e.touches?e.touches[0]:e,box=svg.getBoundingClientRect(),i=Math.max(0,Math.min(s.length-1,Math.round((pt.clientX-box.left)/box.width*(s.length-1)))),[cx,cy]=pts[i],guide=svg.querySelector('#dashGuide'),dot=svg.querySelector('#dashDot');guide.setAttribute('x1',cx);guide.setAttribute('x2',cx);guide.style.display='';dot.setAttribute('cx',cx);dot.setAttribute('cy',cy);tip.style.display='block';tip.style.left=(cx/W*box.width)+'px';tip.innerHTML=`<div style="color:var(--slate)">${s[i].d}</div><div class="num" style="font-weight:750">${eur(s[i].v)}</div>`};svg.onmousemove=svg.ontouchmove=inspect;svg.onmouseleave=()=>{tip.style.display='none';const g=svg.querySelector('#dashGuide');if(g)g.style.display='none';const d=svg.querySelector('#dashDot');if(d){d.setAttribute('cx',pts[pts.length-1][0]);d.setAttribute('cy',pts[pts.length-1][1])}};
 }
 document.querySelectorAll('#dashRange button').forEach(btn=>btn.addEventListener('click',()=>{document.querySelectorAll('#dashRange button').forEach(b=>b.classList.toggle('active',b===btn));draw(btn.dataset.range)}));draw('1y');
})();
</script>
@endpush
