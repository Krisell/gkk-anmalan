import moment from 'moment'

// The server has the final say when a member registers for a competition, so keep this the same as its rule: a confirmed
// time as a helper during the last year, with three weeks' margin. The event is null when it has been deleted.
export function meetsHelperRequirement(registrations = []) {
  const limit = moment().subtract(1, 'year').subtract(3, 'weeks')

  return registrations.some(
    ({ event, presence_confirmed }) => presence_confirmed && event && moment(event.date).isSameOrAfter(limit, 'day'),
  )
}
