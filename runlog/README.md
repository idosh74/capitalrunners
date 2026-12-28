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
make them pending again. The merge requires transactional InnoDB event and
pending tables (and the race table when saving a race).

In the merge dialog, sessions can be marked as warm-up/cool-down for workout
types that support extra distance. Their distance goes into the extra-distance
field; their time and other metrics are excluded from the main workout.
Changing the selection recalculates those fields. If the workout type is changed
to one without extra distance, clear the selections or choose a supported type
before saving.
