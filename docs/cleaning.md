# The cleaning schedule

Members take turns cleaning the gym, in groups of 4 (some have 5 when the members can't be divided evenly). Each group
has two weeks and chooses the day itself. An admin handles the schedule at `/admin/cleaning`. It is dormant until two
things are done, in any order:

1. **The schedule is activated.** A randomized schedule is a draft that only admins see, until it is activated on the
   page. Members then see it at `/cleaning`, and who cleans now on `/insidan`.
2. **The reminders are turned on**, with `CLEANING_REMINDERS_ENABLED=true` on Laravel Cloud and a redeploy.
   `gkk:remind-cleaners` runs daily and emails everyone in an active period that starts within three days or is under
   way, once per person and period. The group whose period is under way when the reminders are turned on therefore gets
   its email the next morning. An admin can send a test to themselves without turning them on.

Each group gets one member from every activity level, by the last visit to the site. Exempted and inactivated members are
left out of all groups, also those that already exist. What is sent is logged in `email_sends`.
