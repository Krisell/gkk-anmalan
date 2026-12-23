# The cleaning schedule

Members take turns cleaning the gym, in groups of 4 (some have 5 when the members can't be divided evenly). Each group
has two weeks and chooses the day itself. An admin handles the schedule at `/admin/cleaning`. Until then it is dormant:
members see nothing of it and get no emails.

## A new schedule

The schedule that is kept outside the site ends with week 28 in 2027, so the first one here is suggested to start with
week 29 (19 July). The next one is suggested to start when the one before it ends.

1. **Members pick their period**, for two weeks unless the admin chooses another last day. Two in each group can pick.
   The others are randomized, so that the members who seldom visit the site are not left to clean with each other. No
   email is sent when the picking opens. Start it about four weeks before the new schedule, so that the first group has
   time to plan. This step can be skipped.
2. **The admin randomizes the rest.** Those who picked keep their period, and every group gets both members who visit the
   site often and members who seldom do. The result is a draft that only admins see. It can be randomized again and
   changed by hand.
3. **The admin activates the draft.** Members then see it at `/cleaning`, and who cleans now on `/insidan`. It replaces
   the active schedule from the day it starts.

Exempted and inactivated members are left out of all groups, also those that already exist.

## What a group has done

The group ticks off its tasks at `/cleaning`, from the first day of its period until a week after the last. The tasks are
in `CleaningPeriod::TASKS`. All members see how much is done in the current period, and admins see it for the last ten
periods too.

## Reminders

They are off until `CLEANING_REMINDERS_ENABLED=true` is set on Laravel Cloud, followed by a redeploy.
`gkk:remind-cleaners` runs daily and emails everyone in an active period that starts within three days or is under way,
once per person and period. The group whose period is under way when the reminders are turned on therefore gets its email
the next morning. An admin can send a test to themselves without turning them on. What is sent is logged in `email_sends`.
