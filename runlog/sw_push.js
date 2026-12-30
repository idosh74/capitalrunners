/**
 * Capital Runners Jerusalem (cp-runners.com) — Web Push Service Worker for Workout Comments
 * Path on server: public_html/runlog/sw_push.js
 */
self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function (event) {
    var fallbackData = {
        title: '💬 תגובה חדשה על האימון שלך • רצי הבירה',
        body: 'חבר/ת קבוצה הגיב/ה על האימון שלך ביומן הריצות.',
        url: 'feed.php',
        tag: 'cpr-comment-notif'
    };

    function displayPush(payload) {
        var p = payload || fallbackData;
        return self.registration.showNotification(p.title || fallbackData.title, {
            body: p.body || fallbackData.body,
            icon: '../logo.jpeg',
            badge: '../logo.jpeg',
            dir: 'rtl',
            lang: 'he',
            tag: p.tag || fallbackData.tag,
            renotify: true,
            data: { url: p.url || fallbackData.url }
        });
    }

    if (event.data) {
        try {
            var parsed = event.data.json();
            if (parsed && (parsed.title || parsed.body)) {
                event.waitUntil(displayPush(parsed));
                return;
            }
        } catch (_e) {}
    }

    event.waitUntil(
        self.registration.pushManager.getSubscription()
            .then(function (sub) {
                var epParam = (sub && sub.endpoint) ? ('&endpoint=' + encodeURIComponent(sub.endpoint)) : '';
                return fetch('./php/notifications_api.php?action=latest_push_payload' + epParam, {
                    credentials: 'include',
                    cache: 'no-store'
                });
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.data && res.data.latest) {
                    return displayPush(res.data.latest);
                }
                return displayPush(fallbackData);
            })
            .catch(function () {
                return displayPush(fallbackData);
            })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var targetRel = (event.notification.data && event.notification.data.url) ? event.notification.data.url : 'feed.php';
    var targetUrl = new URL(targetRel, self.registration.scope).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            for (var i = 0; i < windowClients.length; i++) {
                var client = windowClients[i];
                if (client.url.indexOf('/runlog/') !== -1 && 'focus' in client) {
                    if ('navigate' in client) {
                        return client.navigate(targetUrl).then(function (c) { return c ? c.focus() : null; });
                    }
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});
