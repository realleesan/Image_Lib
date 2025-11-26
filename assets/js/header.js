var Bizweb = Bizweb || {};
Bizweb.store = 'thuvientranh.mysapo.net';
Bizweb.id = 478795;
Bizweb.theme = {"id":902634,"name":"Mendover - Mới","role":"main"};
Bizweb.template = 'index';
if(!Bizweb.fbEventId)  Bizweb.fbEventId = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
var r = Math.random() * 16 | 0, v = c == 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });     

(function () {
    function asyncLoad() {
        var urls = [];
        for (var i = 0; i < urls.length; i++) {
            var s = document.createElement('script');
            s.type = 'text/javascript';
            s.async = true;
            s.src = urls[i];
            var x = document.getElementsByTagName('script')[0];
            x.parentNode.insertBefore(s, x);
        }
    };
    window.attachEvent ? window.attachEvent('onload', asyncLoad) : window.addEventListener('load', asyncLoad, false);
})();


window.BizwebAnalytics = window.BizwebAnalytics || {};
window.BizwebAnalytics.meta = window.BizwebAnalytics.meta || {};
window.BizwebAnalytics.meta.currency = 'VND';
window.BizwebAnalytics.tracking_url = '/s';

var meta = {};


for (var attr in meta) {
window.BizwebAnalytics.meta[attr] = meta[attr];
}

!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1225908894282320');
fbq('track', 'PageView'); 