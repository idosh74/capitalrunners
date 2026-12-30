# capitalrunners
the capital runners running group

## Garmin workout merging

All runners can merge their pending Garmin activities from the same day into
one workout. Merging processes the selected pending imports; deleting the
resulting workout does not make them pending again. The merge requires
transactional InnoDB event and pending tables (and the race table when saving a
race).

In the merge dialog, sessions can be marked as warm-up/cool-down for workout
types that support extra distance. Their distance goes into the extra-distance
field; their time and other metrics are excluded from the main workout.
Changing the selection recalculates those fields. If the workout type is changed
to one without extra distance, clear the selections or choose a supported type
before saving.
