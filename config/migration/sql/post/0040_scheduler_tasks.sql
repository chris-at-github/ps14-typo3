-- Post (after the wizards): scheduler tasks of v14. The core wizard schedulerDatabaseStorageMigration has
-- converted the v12 tasks to the columns tasktype/parameters/execution_details before.
-- The warming tasks [5]/[6] are replaced by ps14_crawler (wizard ps14Site_crawlerSchedulerTasksMigration).
-- Idempotent: the DELETE matches only once, the INSERT runs only without an existing task.

-- [3] file storage indexing: disabled in v12, not needed
DELETE FROM tx_scheduler_task
WHERE uid = 3 AND tasktype = 'TYPO3\\CMS\\Scheduler\\Task\\FileStorageIndexingTask';

-- kist:pdf:cleanup daily at 03:30 (files of deleted PDFs, PDFs of deleted pages, temporary files)
INSERT INTO tx_scheduler_task (
	crdate, disable, deleted, description, nextexecution, task_group, pid, tasktype, priority, parameters,
	execution_details, ip_mask
)
SELECT
	UNIX_TIMESTAMP(), 0, 0, 'Page as PDF: clean up stored files',
	UNIX_TIMESTAMP(TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '03:30:00')), 0, 0, 'kist:pdf:cleanup', 100,
	'{"commandIdentifier":"kist:pdf:cleanup","arguments":[],"options":{"dry-run":false},"optionValues":{"dry-run":false}}',
	CONCAT('{"start":', UNIX_TIMESTAMP(), ',"end":0,"interval":0,"multiple":false,"cronCmd":"30 3 * * *","isNewSingleExecution":false}'),
	2
FROM DUAL
WHERE NOT EXISTS (
	SELECT 1 FROM tx_scheduler_task WHERE tasktype = 'kist:pdf:cleanup' AND deleted = 0
);
