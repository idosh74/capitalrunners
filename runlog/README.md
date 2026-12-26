# capitalrunners
the capital runners running group

## Garmin merge testing

Pending Garmin activities from the same day can be merged into one workout.
The server-side rollout settings are in `php/garmin_merge_common.php`: the
feature is initially enabled only for the configured test runner. Set
`GARMIN_MERGE_ENABLED_FOR_ALL` to `true` to enable merging for everyone; the
test-copy control remains restricted to the configured test runners.

The test runner can create a labeled pending test copy from an existing import.
Merging processes both pending imports; deleting the resulting workout does not
make them pending again. Lap tables use Garmin detail data when available, or
the previously stored lap summary. Older imports may not contain complete lap
details. The merge requires transactional InnoDB event and pending tables.
