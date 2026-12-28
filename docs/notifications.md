# Notifications

Members are told about what they have not answered yet:

- **New competitions** that are open for registration.
- **New events** that need helpers (_Ny funktionärsanmälan öppen_).

`gkk:notify-members` sends them the morning after they were added. Several competitions on the same morning are sent as
one notification, and so are several events. Admins can also send one to the members they choose at
`/admin/notifications`, where everything that was sent is listed.

Admins are also reminded of the important deadlines in the plan for the year (_Årshjul_) that are not checked off.
`gkk:remind-of-year-plan` sends it the chosen number of days before, and again the day before the last day. For an
approximate time, the days are counted from the start of it.

All active members see them under the bell in the navbar (`/notifications`). The number of new ones
is updated while the page is open, when one arrives on the device or the member returns to the app. One is read when the
member has opened it on the phone, the list, or the page of the competition or event that it is about. They are saved for
six months, in Laravel's table `notifications`.

Members who want them on their phone or computer too (push notifications) turn them on per device at `/profile` or
`/notifications`. On an iPhone that is only possible when the site is opened from the home screen, and it requires iOS
16.4.

The number of new ones is also shown on the icon of the app on an iPhone, if the member has turned on push notifications
there. It is updated when a notification arrives and when a page is opened in the app, so it can be too high for a while
if they were read somewhere else. Android has no numbers, and shows a dot by itself.

## Turning on push notifications

They are off until these are set on Laravel Cloud, followed by a redeploy:

- `VAPID_PUBLIC_KEY` and `VAPID_PRIVATE_KEY`, which identify the site to the push services. Create them once with
  `php artisan webpush:vapid --show`. If they are replaced, everyone has to turn the notifications on again.
- `PUSH_NOTIFICATIONS_FOR`, which says who is told about new competitions, events and deadlines, also under the bell. The others
  don't see the setting for push notifications at all.
  - The email address you sign in with: only you. Separate several with commas.
  - `all`: all members.

## Who gets them

Those who have turned them on have a bell in _Konton_, where there is also a filter for them. The pages for emailing
members about a competition or an event can select the ones who don't get notifications.

That a notification was sent does not say that it was shown: the phone can have them silenced. Devices that no longer
accept them are removed when a notification is sent.

## Trying them out

1. Open the site from the home screen, go to _Profil_ → _Notiser_ and turn them on.
2. _Skicka ett test_ sends one of each kind to your own devices.
3. To try the real thing, add a competition or an event and wait until the next morning, or run
   `php artisan gkk:notify-members` on Laravel Cloud.

Each one is only announced once, also when just a few can get the notifications. Those who get access later are not
told about the ones that were added before. Failed notifications are in the log as `Push notification failed`.

## Opening the page of a notification

A tap is reported to `public/sw.js`, which opens the page. An iPhone can't open a new window when the app is already
running, so the page of the app is changed instead.

An iPhone doesn't always report the tap when the app is already running
([WebKit bug 268797](https://bugs.webkit.org/show_bug.cgi?id=268797)). It just shows the app again, on the page it was
on. So when the app is shown again, it asks the server which notifications were sent to the member
(`/push-subscriptions/messages`), and opens the latest one that is gone from the phone's list
(`resources/js/modules/tappedNotification.js`). One that was swiped away is also gone from the list, so its page is
opened too. Nothing is opened if the member has typed something on the page.
