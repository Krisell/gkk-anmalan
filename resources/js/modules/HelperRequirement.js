// The server has the final say when a member registers for a competition, so keep this the same as its rule: a confirmed
// time as a helper during the last year, with three weeks' margin. The event is null when it has been deleted.
export function meetsHelperRequirement(registrations = []) {
  const limit = new Date()
  limit.setFullYear(limit.getFullYear() - 1)
  limit.setDate(limit.getDate() - 3 * 7)
  // Written like the event's date, e.g. 2026-01-31, so that the two can be compared
  const limitDate = limit.toLocaleDateString('sv-SE')

  return registrations.some(({ event, presence_confirmed }) => presence_confirmed && event?.date >= limitDate)
}
