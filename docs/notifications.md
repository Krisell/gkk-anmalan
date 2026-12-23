# Push notifications

Members can get notifications on their phone or computer about competitions they have not answered yet:

- **New competitions** that are open for registration, the morning after they were added.
- **Registration that closes soon**, three days before the last day.

`gkk:notify-members-of-competitions` sends them daily. Several competitions on the same morning are sent as one
notification. Each member turns them on per device at `/profile`. On an iPhone that is only possible when the site is
opened from the home screen, and it requires iOS 16.4.

## Turning them on

They are off until these are set on Laravel Cloud, followed by a redeploy:

- `VAPID_PUBLIC_KEY` and `VAPID_PRIVATE_KEY`, which identify the site to the push services. Create them once with
  `php artisan webpush:vapid --show`. If they are replaced, everyone has to turn the notifications on again.
- `PUSH_NOTIFICATIONS_FOR`, which says who can get them. The others don't see the setting at all.
  - The email address you sign in with: only you. Separate several with commas.
  - `all`: all members.

## Who gets them

Those who have turned them on have a bell in _Konton_, where there is also a filter for them. The page for emailing
members about a competition can select the ones who don't get notifications.

That a notification was sent does not say that it was shown: the phone can have them silenced. Devices that no longer
accept them are removed when a notification is sent.

## Trying them out

1. Open the site from the home screen, go to _Profil_ → _Notiser_ and turn them on.
2. _Skicka ett test_ sends one of each kind to your own devices.
3. To try the real thing, add a competition and wait until the next morning, or run
   `php artisan gkk:notify-members-of-competitions` on Laravel Cloud.

A competition is only announced once, also when just a few can get the notifications. Those who get access later are not
told about the ones that were added before. Failed notifications are in the log as `Push notification failed`.

## Opening the page of a notification

A tap is reported to `public/sw.js`, which opens the page. An iPhone can't open a new window when the app is already
running, so the page of the app is changed instead.

An iPhone doesn't always report the tap when the app is already running
([WebKit bug 268797](https://bugs.webkit.org/show_bug.cgi?id=268797)). It just shows the app again, on the page it was
on. So when the app is shown again, it asks the server which notifications were sent to the member
(`sent_push_messages`), and opens the latest one that is gone from the phone's list
(`resources/js/modules/tappedNotification.js`). One that was swiped away is also gone from the list, so its page is
opened too. Nothing is opened if the member has typed something on the page.

The rows are deleted after a week.
