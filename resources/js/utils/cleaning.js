/** E.g. "Anna Alm, 3 augusti". The name is missing if the account has been removed. */
export const doneBy = (task) => [task.done.by, task.done.on].filter(Boolean).join(', ')
