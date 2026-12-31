{{-- IDs are validated in the dashboard. This partial is rendered only after cookie consent when required.
     The vendor scripts start on the visitor's first scroll, touch, mouse move or key press, not with the page: together
     they block the browser for about 0.75s on a phone (PageSpeed 100 -> 88). Calls made before then wait in each tag's
     queue (gtag's dataLayer is set up in the layout). On the thank-you page they start at once: the ads count a conversion
     from its page view, and the Lead event fires when it loads. --}}
<script>
window.hululLater=(function(w){var q=[],done=false,ev=['pointerdown','pointermove','touchstart','keydown','scroll','wheel'];
function run(){if(done)return;done=true;ev.forEach(function(e){w.removeEventListener(e,run,{passive:true})});q.splice(0).forEach(function(f){try{f()}catch(x){}})}
@if (request()->routeIs('*.thanks'))run();@else ev.forEach(function(e){w.addEventListener(e,run,{passive:true})});@endif
return function(f){done?f():q.push(f)}})(window);
</script>
@if ($tracking->enabled('gtm'))
<script>
hululLater(function(){
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});
var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';
j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer',{{ \Illuminate\Support\Js::from($tracking->id('gtm')) }});
});
</script>
@endif
@if ($tracking->enabled('ga4') || $tracking->enabled('google_ads'))
@php($googleTag = $tracking->enabled('ga4') ? $tracking->id('ga4') : $tracking->id('google_ads'))
<script>
hululLater(function(){var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id={{ rawurlencode($googleTag) }}';document.head.appendChild(s)});
gtag('js', new Date());
@if ($tracking->enabled('ga4'))gtag('config', {{ \Illuminate\Support\Js::from($tracking->id('ga4')) }});@endif
@if ($tracking->enabled('google_ads'))gtag('config', {{ \Illuminate\Support\Js::from($tracking->id('google_ads')) }});@endif
</script>
@endif
@if ($tracking->enabled('meta'))
<script>
hululLater(function(){
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=true;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=true;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', {{ \Illuminate\Support\Js::from($tracking->id('meta')) }});
fbq('track','PageView');
});
</script>
@endif
@if ($tracking->enabled('tiktok'))
<script>
hululLater(function(){
!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=['page','track','identify','instances','debug','on','off','once','ready','alias','group','enableCookie','disableCookie'];
ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};
ttq.load=function(e,n){var i='https://analytics.tiktok.com/i18n/pixel/events.js';ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=i;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};
var o=d.createElement('script');o.type='text/javascript';o.async=true;o.src=i+'?sdkid='+e+'&lib='+t;var a=d.getElementsByTagName('script')[0];a.parentNode.insertBefore(o,a)};
ttq.load({{ \Illuminate\Support\Js::from($tracking->id('tiktok')) }});ttq.page();
}(window,document,'ttq');
});
</script>
@endif
@if ($tracking->enabled('snapchat'))
<script>
hululLater(function(){
(function(e,t,n){if(e.snaptr)return;var a=e.snaptr=function(){a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};
a.queue=[];var s='script',r=t.createElement(s);r.async=true;r.src=n;var u=t.getElementsByTagName(s)[0];u.parentNode.insertBefore(r,u)})
(window,document,'https://sc-static.net/scevent.min.js');
snaptr('init',{{ \Illuminate\Support\Js::from($tracking->id('snapchat')) }});
snaptr('track','PAGE_VIEW');
});
</script>
@endif
@if ($tracking->enabled('x'))
<script>
hululLater(function(){
!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments)},
s.version='1.1',s.queue=[],u=t.createElement(n),u.async=true,u.src='https://static.ads-twitter.com/uwt.js',
a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,'script');
twq('config',{{ \Illuminate\Support\Js::from($tracking->id('x')) }});
});
</script>
@endif
@if ($tracking->enabled('linkedin'))
<script>
hululLater(function(){
window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];
window._linkedin_data_partner_ids.push({{ \Illuminate\Support\Js::from($tracking->id('linkedin')) }});
(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}
var s=document.getElementsByTagName('script')[0],b=document.createElement('script');b.type='text/javascript';b.async=true;
b.src='https://snap.licdn.com/li.lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s)})(window.lintrk);
});
</script>
@endif
@if ($tracking->enabled('pinterest'))
<script>
hululLater(function(){
!function(e){if(!window.pintrk){window.pintrk=function(){window.pintrk.queue.push(Array.prototype.slice.call(arguments))};
var n=window.pintrk;n.queue=[],n.version='3.0';var t=document.createElement('script');t.async=true;t.src=e;
var r=document.getElementsByTagName('script')[0];r.parentNode.insertBefore(t,r)}}('https://s.pinimg.com/ct/core.js');
pintrk('load',{{ \Illuminate\Support\Js::from($tracking->id('pinterest')) }});
pintrk('page');
});
</script>
@endif
@if ($tracking->enabled('clarity'))
<script>
hululLater(function(){
(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;
y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})
(window,document,'clarity','script',{{ \Illuminate\Support\Js::from($tracking->id('clarity')) }});
});
</script>
@endif
