ALTER TABLE tickets
ADD COLUMN ticket_status ENUM('on_going','delayed','rescheduled','cancelled','escalate','complete')
NULL DEFAULT NULL
AFTER status;
