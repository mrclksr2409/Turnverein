<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the abilities that let AI clients manage the club data, e.g. through an MCP plugin.
 *
 * The hooks only fire on WordPress 6.9 and higher, older versions ignore this class.
 * Labels and messages are German like the admin; descriptions are read by the AI and are English.
 */
class Turnverein_Abilities {

    const CATEGORY = 'turnverein';

    /** Field names in the abilities => database columns. */
    const FACILITY_FIELDS = array(
        'name'        => 'name',
        'street'      => 'strasse',
        'postcode'    => 'plz',
        'city'        => 'ort',
        'capacity'    => 'kapazitaet',
        'description' => 'beschreibung',
    );

    const TRAINER_FIELDS = array(
        'first_name' => 'vorname',
        'last_name'  => 'nachname',
        'email'      => 'email',
        'phone'      => 'telefon',
        'sport'      => 'sportart',
        'license'    => 'lizenz',
        'image_id'   => 'bild_id',
    );

    const GROUP_FIELDS = array(
        'name'        => 'name',
        'min_age'     => 'min_alter',
        'max_age'     => 'max_alter',
        'max_members' => 'max_mitglieder',
        'description' => 'beschreibung',
    );

    private $sportstaetten;
    private $trainer;
    private $gruppen;
    private $trainingszeiten;

    public function __construct() {
        $this->sportstaetten   = new Turnverein_Sportstaetten();
        $this->trainer         = new Turnverein_Trainer();
        $this->gruppen         = new Turnverein_Gruppen();
        $this->trainingszeiten = new Turnverein_Trainingszeiten();

        add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
        add_action( 'wp_abilities_api_init',            array( $this, 'register' ) );
    }

    public function register_category() {
        wp_register_ability_category(
            self::CATEGORY,
            array(
                'label'       => __( 'Turnverein', 'turnverein' ),
                'description' => __( 'Sportstätten, Trainer, Gruppen und Trainingszeiten verwalten.', 'turnverein' ),
            )
        );
    }

    public function register() {
        $read   = array(
            'readonly'    => true,
            'destructive' => false,
            'idempotent'  => true,
        );
        $change = array(
            'readonly'    => false,
            'destructive' => true,
            'idempotent'  => true,
        );
        // No "destructive" value: MCP plugins may enable abilities marked as not destructive without asking.
        $create = array(
            'readonly'   => false,
            'idempotent' => false,
        );

        $facility_id = self::id_schema( 'Facility ID from turnverein/facilities-query.' );
        $trainer_id  = self::id_schema( 'Trainer ID from turnverein/trainers-query.' );
        $group_id    = self::id_schema( 'Group ID from turnverein/groups-query.' );
        $slot_id     = self::id_schema( 'Training time ID from turnverein/schedule-query or turnverein/groups-query.' );
        $search      = array( 'type' => 'string' );
        $deleted     = array( 'deleted' => array( 'type' => 'boolean' ) );

        // Sportstätten.

        $this->add(
            'facilities-query',
            __( 'Sportstätten suchen', 'turnverein' ),
            'List the sports facilities (Sportstätten) of the club with address, capacity and number of training times, in the order used on the website.',
            array( 'search' => $search + array( 'description' => 'Text in the name, address or description.' ) ) + self::paging(),
            array(),
            self::list_output( 'facilities', self::facility_schema() ),
            $read
        );

        $this->add(
            'facility-create',
            __( 'Sportstätte anlegen', 'turnverein' ),
            'Create a sports facility. There are no drafts: it appears immediately on pages that list all facilities. Search first, so nothing is created twice.',
            self::facility_input(),
            array( 'name' ),
            array( 'facility' => self::facility_schema() ),
            $create
        );

        $this->add(
            'facility-update',
            __( 'Sportstätte ändern', 'turnverein' ),
            'Change a sports facility. Only the submitted fields change; an empty text clears a field. Live immediately, there are no revisions.',
            array( 'id' => $facility_id ) + self::facility_input(),
            array( 'id' ),
            array( 'facility' => self::facility_schema() ),
            $change
        );

        $this->add(
            'facility-delete',
            __( 'Sportstätte löschen', 'turnverein' ),
            'Delete a sports facility AND all of its training times permanently; there is no trash. Look at turnverein/schedule-query for this facility first and tell the user which training times will be lost.',
            array( 'id' => $facility_id ),
            array( 'id' ),
            $deleted + array(
                'facility'               => self::facility_schema(),
                'deleted_training_times' => self::slots_schema( 'The training times that were deleted with it.' ),
            ),
            $change
        );

        // Trainer.

        $this->add(
            'trainers-query',
            __( 'Trainer suchen', 'turnverein' ),
            'Find trainers with their email, phone number, sport, license, picture and groups. This is personal data of real people, use only what the task needs.',
            array(
                'search'   => $search + array( 'description' => 'Text in the name, email, phone number, sport or license.' ),
                'group_id' => $group_id,
            ) + self::paging(),
            array(),
            self::list_output( 'trainers', self::trainer_schema() ),
            $read
        );

        $this->add(
            'trainer-create',
            __( 'Trainer anlegen', 'turnverein' ),
            'Create a trainer. Name, phone and picture become public once the trainer is assigned to a group that is shown on the website; assign groups with turnverein/group-update. Search first, so nobody is created twice.',
            self::trainer_input(),
            array( 'first_name', 'last_name' ),
            array( 'trainer' => self::trainer_schema() ),
            $create
        );

        $this->add(
            'trainer-update',
            __( 'Trainer ändern', 'turnverein' ),
            'Change a trainer. Only the submitted fields change; an empty text clears a field. Live immediately, there are no revisions. Groups are assigned with turnverein/group-update.',
            array( 'id' => $trainer_id ) + self::trainer_input(),
            array( 'id' ),
            array( 'trainer' => self::trainer_schema() ),
            $change
        );

        $this->add(
            'trainer-delete',
            __( 'Trainer löschen', 'turnverein' ),
            'Delete a trainer permanently; there is no trash. The trainer is removed from all groups and training times; those are kept. The picture stays in the media library.',
            array( 'id' => $trainer_id ),
            array( 'id' ),
            $deleted + array( 'trainer' => self::trainer_schema() ),
            $change
        );

        // Gruppen.

        $this->add(
            'groups-query',
            __( 'Gruppen suchen', 'turnverein' ),
            'Find training groups with age range, trainers and training times.',
            array(
                'search'     => $search + array( 'description' => 'Text in the name or description.' ),
                'trainer_id' => $trainer_id,
                'age'        => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'maximum'     => 120,
                    'description' => 'Only groups open to this age. Groups without an age limit are included.',
                ),
            ) + self::paging(),
            array(),
            self::list_output( 'groups', self::group_schema() ),
            $read
        );

        $this->add(
            'group-create',
            __( 'Gruppe anlegen', 'turnverein' ),
            'Create a training group. There are no drafts: with trainers it appears immediately on pages that list all groups. Add training times with turnverein/slot-create. Search first, so nothing is created twice.',
            self::group_input( 'Trainers of the group.' ),
            array( 'name' ),
            array( 'group' => self::group_schema() ),
            $create
        );

        $this->add(
            'group-update',
            __( 'Gruppe ändern', 'turnverein' ),
            'Change a training group or its trainers. Only the submitted fields change; an empty text clears a field. Live immediately, there are no revisions.',
            array( 'id' => $group_id ) + self::group_input( 'Replaces all current trainers; an empty list removes them. To add one, send the current ones as well. A training time that names a removed trainer shows all trainers of the group again.' ),
            array( 'id' ),
            array( 'group' => self::group_schema() ),
            $change
        );

        $this->add(
            'group-delete',
            __( 'Gruppe löschen', 'turnverein' ),
            'Delete a training group permanently; there is no trash. Its trainers are kept. Its training times are kept as free slots, shown as "Freier Slot" on the website, and can be deleted with turnverein/slot-delete.',
            array( 'id' => $group_id ),
            array( 'id' ),
            $deleted + array(
                'group'      => self::group_schema(),
                'free_slots' => self::slots_schema( 'The former training times of the group, now free slots.' ),
            ),
            $change
        );

        // Trainingszeiten.

        $this->add(
            'schedule-query',
            __( 'Belegungsplan lesen', 'turnverein' ),
            'Read the weekly schedule (Belegungsplan): all training times by facility, weekday and time. Slots without a group are free or reserved, see their note.',
            array(
                'facility_id' => $facility_id,
                'weekday'     => self::weekday_schema(),
                'group_id'    => $group_id,
                'trainer_id'  => $trainer_id,
                'free_only'   => array(
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Only slots without a group.',
                ),
            ) + self::paging( 100 ),
            array(),
            self::list_output( 'training_times', self::slot_schema() ),
            $read
        );

        $slot_output = array(
            'training_time' => self::slot_schema(),
            'overlaps'      => self::slots_schema( 'Warning: other training times in the same facility at the same time. It was saved anyway, because a facility can be shared. Tell the user about them.' ),
        );

        $this->add(
            'slot-create',
            __( 'Trainingszeit anlegen', 'turnverein' ),
            'Create a weekly training time in a facility, or a free slot without a group. Live on the website immediately. Overlapping times are saved and reported in "overlaps"; check turnverein/schedule-query first to avoid them.',
            self::slot_input(),
            array( 'facility_id', 'weekday', 'start', 'end' ),
            $slot_output,
            $create
        );

        $this->add(
            'slot-update',
            __( 'Trainingszeit ändern', 'turnverein' ),
            'Change a weekly training time. Only the submitted fields change, live on the website immediately. If the group changes, a selected trainer who does not train the new group is reset to all trainers. Overlapping times are saved and reported in "overlaps".',
            array( 'id' => $slot_id ) + self::slot_input(),
            array( 'id' ),
            $slot_output,
            $change
        );

        $this->add(
            'slot-delete',
            __( 'Trainingszeit löschen', 'turnverein' ),
            'Delete one weekly training time permanently; there is no trash. Group, trainers and facility are kept.',
            array( 'id' => $slot_id ),
            array( 'id' ),
            $deleted + array( 'training_time' => self::slot_schema() ),
            $change
        );
    }

    /**
     * Registers one ability. "slot-create" is handled by the method slot_create().
     *
     * @param string   $name        Name without the namespace.
     * @param string   $label       Label in the admin.
     * @param string   $description Description for the AI.
     * @param array    $input       Input properties.
     * @param string[] $required    Required input properties.
     * @param array    $output      Output properties.
     * @param array    $annotations Behavior hints.
     */
    private function add( $name, $label, $description, $input, $required, $output, $annotations ) {
        $input_schema = array(
            'type'                 => 'object',
            'properties'           => $input,
            'additionalProperties' => false,
        );
        if ( $required ) {
            $input_schema['required'] = $required;
        } else {
            $input_schema['default'] = array();
        }

        wp_register_ability(
            'turnverein/' . $name,
            array(
                'label'               => $label,
                'description'         => $description,
                'category'            => self::CATEGORY,
                'input_schema'        => $input_schema,
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => $output,
                ),
                'execute_callback'    => array( $this, str_replace( '-', '_', $name ) ),
                'permission_callback' => array( $this, 'can_manage' ),
                'meta'                => array( 'annotations' => $annotations ),
            )
        );
    }

    /** Same capability as the admin pages. */
    public function can_manage() {
        return current_user_can( 'manage_options' );
    }

    // -------------------------------------------------------------------------
    // Sportstätten
    // The Abilities API has already checked the input of all callbacks against the schema.
    // -------------------------------------------------------------------------

    public function facilities_query( $input = array() ) {
        $input = (array) $input;
        $items = array();
        foreach ( $this->facilities() as $item ) {
            if ( self::matches( $input, $item, array( 'name', 'street', 'postcode', 'city', 'description' ) ) ) {
                $items[] = $item;
            }
        }
        return self::page( 'facilities', $items, $input );
    }

    public function facility_create( $input ) {
        return $this->save_facility( (array) $input, null );
    }

    public function facility_update( $input ) {
        $input = (array) $input;
        $row   = $this->sportstaetten->get( (int) $input['id'] );
        return $row ? $this->save_facility( $input, $row ) : self::not_found( 'Sportstätte', $input['id'] );
    }

    public function facility_delete( $input ) {
        $input = (array) $input;
        $id    = (int) $input['id'];
        $item  = self::find( $this->facilities(), $id );
        if ( ! $item ) {
            return self::not_found( 'Sportstätte', $id );
        }

        $slots = self::filter( $this->slots(), 'facility_id', $id );
        if ( false === $this->trainingszeiten->delete_by_sportstaette( $id ) || ! $this->sportstaetten->delete( $id ) ) {
            return self::not_saved();
        }
        return array(
            'deleted'                => true,
            'facility'               => $item,
            'deleted_training_times' => $slots,
        );
    }

    private function save_facility( $input, $row ) {
        $data = self::values( $input, self::FACILITY_FIELDS, array( 'name' ) );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $id = self::save( $this->sportstaetten, $row, $data );
        return $id ? array( 'facility' => self::find( $this->facilities(), $id ) ) : self::not_saved();
    }

    /** All facilities as ability output, in the admin order. */
    private function facilities() {
        $counts = array_count_values( wp_list_pluck( $this->slots(), 'facility_id' ) );
        $items  = array();
        foreach ( $this->sportstaetten->get_all() as $row ) {
            $id      = (int) $row->id;
            $items[] = array(
                'id'             => $id,
                'name'           => self::text( $row->name ),
                'street'         => self::text( $row->strasse ),
                'postcode'       => self::text( $row->plz ),
                'city'           => self::text( $row->ort ),
                'capacity'       => (int) $row->kapazitaet,
                'description'    => self::text( $row->beschreibung ),
                'training_times' => isset( $counts[ $id ] ) ? $counts[ $id ] : 0,
            );
        }
        return $items;
    }

    // -------------------------------------------------------------------------
    // Trainer
    // -------------------------------------------------------------------------

    public function trainers_query( $input = array() ) {
        $input = (array) $input;
        $items = array();
        foreach ( $this->trainers() as $item ) {
            if ( ! empty( $input['group_id'] ) && ! self::find( $item['groups'], (int) $input['group_id'] ) ) {
                continue;
            }
            // Full name, so that "Anna Alt" is found.
            $name = array( 'full_name' => $item['first_name'] . ' ' . $item['last_name'] );
            if ( self::matches( $input, $name + $item, array( 'full_name', 'email', 'phone', 'sport', 'license' ) ) ) {
                $items[] = $item;
            }
        }
        return self::page( 'trainers', $items, $input );
    }

    public function trainer_create( $input ) {
        return $this->save_trainer( (array) $input, null );
    }

    public function trainer_update( $input ) {
        $input = (array) $input;
        $row   = $this->trainer->get( (int) $input['id'] );
        return $row ? $this->save_trainer( $input, $row ) : self::not_found( 'Trainer', $input['id'] );
    }

    public function trainer_delete( $input ) {
        $input = (array) $input;
        $id    = (int) $input['id'];
        $item  = self::find( $this->trainers(), $id );
        if ( ! $item ) {
            return self::not_found( 'Trainer', $id );
        }

        if ( false === $this->trainingszeiten->clear_trainer( $id ) || ! $this->trainer->delete( $id ) ) {
            return self::not_saved();
        }
        return array(
            'deleted' => true,
            'trainer' => $item,
        );
    }

    private function save_trainer( $input, $row ) {
        $data = self::values( $input, self::TRAINER_FIELDS, array( 'first_name', 'last_name' ) );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $id = self::save( $this->trainer, $row, $data );
        return $id ? array( 'trainer' => self::find( $this->trainers(), $id ) ) : self::not_saved();
    }

    /** All trainers as ability output, by last name. */
    private function trainers() {
        $groups = array();
        $map    = $this->gruppen->get_trainer_map();
        foreach ( $this->gruppen->get_all() as $row ) {
            $trainer_ids = isset( $map[ (int) $row->id ] ) ? array_keys( $map[ (int) $row->id ] ) : array();
            foreach ( $trainer_ids as $trainer_id ) {
                $groups[ $trainer_id ][] = self::reference( $row->id, $row->name );
            }
        }

        $items = array();
        foreach ( $this->trainer->get_all() as $row ) {
            $id      = (int) $row->id;
            $items[] = array(
                'id'         => $id,
                'first_name' => self::text( $row->vorname ),
                'last_name'  => self::text( $row->nachname ),
                'email'      => (string) $row->email,
                'phone'      => self::text( $row->telefon ),
                'sport'      => self::text( $row->sportart ),
                'license'    => self::text( $row->lizenz ),
                'image_id'   => (int) $row->bild_id,
                'image_url'  => $row->bild_id ? (string) wp_get_attachment_image_url( (int) $row->bild_id, 'full' ) : '',
                'groups'     => isset( $groups[ $id ] ) ? $groups[ $id ] : array(),
            );
        }
        return $items;
    }

    // -------------------------------------------------------------------------
    // Gruppen
    // -------------------------------------------------------------------------

    public function groups_query( $input = array() ) {
        $input = (array) $input;
        $items = array();
        foreach ( $this->groups() as $item ) {
            if ( ! empty( $input['trainer_id'] ) && ! self::find( $item['trainers'], (int) $input['trainer_id'] ) ) {
                continue;
            }
            if ( isset( $input['age'] ) ) {
                $age = (int) $input['age'];
                if ( ( null !== $item['min_age'] && $age < $item['min_age'] ) || ( null !== $item['max_age'] && $age > $item['max_age'] ) ) {
                    continue;
                }
            }
            if ( self::matches( $input, $item, array( 'name', 'description' ) ) ) {
                $items[] = $item;
            }
        }
        return self::page( 'groups', $items, $input );
    }

    public function group_create( $input ) {
        return $this->save_group( (array) $input, null );
    }

    public function group_update( $input ) {
        $input = (array) $input;
        $row   = $this->gruppen->get( (int) $input['id'] );
        return $row ? $this->save_group( $input, $row ) : self::not_found( 'Gruppe', $input['id'] );
    }

    public function group_delete( $input ) {
        $input = (array) $input;
        $id    = (int) $input['id'];
        $item  = self::find( $this->groups(), $id );
        if ( ! $item ) {
            return self::not_found( 'Gruppe', $id );
        }

        if ( false === $this->trainingszeiten->clear_gruppe( $id ) || ! $this->gruppen->delete( $id ) ) {
            return self::not_saved();
        }

        $slot_ids = wp_list_pluck( $item['training_times'], 'id' );
        $free     = array();
        foreach ( $this->slots() as $slot ) {
            if ( in_array( $slot['id'], $slot_ids, true ) ) {
                $free[] = $slot;
            }
        }
        return array(
            'deleted'    => true,
            'group'      => $item,
            'free_slots' => $free,
        );
    }

    private function save_group( $input, $row ) {
        $data = self::values( $input, self::GROUP_FIELDS, array( 'name' ) );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        if ( isset( $data['min_alter'] ) || isset( $data['max_alter'] ) ) {
            $ages = $data + (array) $row;
            if ( isset( $ages['min_alter'], $ages['max_alter'] ) && (int) $ages['min_alter'] > (int) $ages['max_alter'] ) {
                return self::invalid( __( 'Das Mindestalter ist höher als das Höchstalter.', 'turnverein' ) );
            }
        }

        if ( isset( $input['trainer_ids'] ) ) {
            $data['trainer_ids'] = array_map( 'intval', $input['trainer_ids'] );
            foreach ( $data['trainer_ids'] as $trainer_id ) {
                if ( ! $this->trainer->get( $trainer_id ) ) {
                    return self::not_found( 'Trainer', $trainer_id );
                }
            }
        } else {
            // The repository always replaces the trainers.
            $data['trainer_ids'] = $row ? $this->gruppen->get_trainer_ids( $row->id ) : array();
        }

        $id = self::save( $this->gruppen, $row, $data );
        return $id ? array( 'group' => self::find( $this->groups(), $id ) ) : self::not_saved();
    }

    /** All groups as ability output, by name. */
    private function groups() {
        $slots = array();
        foreach ( $this->slots() as $slot ) {
            $slots[ $slot['group_id'] ][] = $slot;
        }

        $map   = $this->gruppen->get_trainer_map();
        $items = array();
        foreach ( $this->gruppen->get_all() as $row ) {
            $id      = (int) $row->id;
            $items[] = array(
                'id'             => $id,
                'name'           => self::text( $row->name ),
                'min_age'        => null === $row->min_alter ? null : (int) $row->min_alter,
                'max_age'        => null === $row->max_alter ? null : (int) $row->max_alter,
                'max_members'    => (int) $row->max_mitglieder,
                'description'    => self::text( $row->beschreibung ),
                'trainers'       => self::references( isset( $map[ $id ] ) ? $map[ $id ] : array() ),
                'training_times' => isset( $slots[ $id ] ) ? $slots[ $id ] : array(),
            );
        }
        return $items;
    }

    // -------------------------------------------------------------------------
    // Trainingszeiten
    // -------------------------------------------------------------------------

    public function schedule_query( $input = array() ) {
        $input = (array) $input;
        $items = $this->slots();
        if ( isset( $input['weekday'] ) ) {
            $items = self::filter( $items, 'weekday', $input['weekday'] );
        }
        foreach ( array( 'facility_id', 'group_id' ) as $key ) {
            if ( isset( $input[ $key ] ) ) {
                $items = self::filter( $items, $key, (int) $input[ $key ] );
            }
        }
        if ( isset( $input['free_only'] ) && rest_sanitize_boolean( $input['free_only'] ) ) {
            $items = self::filter( $items, 'group_id', 0 );
        }
        if ( isset( $input['trainer_id'] ) ) {
            $by_trainer = array();
            foreach ( $items as $item ) {
                if ( self::find( $item['trainers'], (int) $input['trainer_id'] ) ) {
                    $by_trainer[] = $item;
                }
            }
            $items = $by_trainer;
        }
        return self::page( 'training_times', $items, $input );
    }

    public function slot_create( $input ) {
        return $this->save_slot( (array) $input, null );
    }

    public function slot_update( $input ) {
        $input = (array) $input;
        $row   = $this->trainingszeiten->get( (int) $input['id'] );
        return $row ? $this->save_slot( $input, $row ) : self::not_found( 'Trainingszeit', $input['id'] );
    }

    public function slot_delete( $input ) {
        $input = (array) $input;
        $id    = (int) $input['id'];
        $item  = self::find( $this->slots(), $id );
        if ( ! $item ) {
            return self::not_found( 'Trainingszeit', $id );
        }
        if ( ! $this->trainingszeiten->delete( $id ) ) {
            return self::not_saved();
        }
        return array(
            'deleted'       => true,
            'training_time' => $item,
        );
    }

    private function save_slot( $input, $row ) {
        $data = self::values( $input, array( 'note' => 'notiz' ), array() );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $columns = array(
            'facility_id' => 'sportstaette_id',
            'group_id'    => 'gruppe_id',
            'trainer_id'  => 'trainer_id',
        );
        foreach ( $columns as $name => $column ) {
            if ( isset( $input[ $name ] ) ) {
                $data[ $column ] = (int) $input[ $name ];
            }
        }
        if ( isset( $input['weekday'] ) ) {
            $data['wochentag'] = array_search( $input['weekday'], Turnverein_Trainingszeiten::$wochentage, true );
        }
        foreach ( array( 'start' => 'startzeit', 'end' => 'endzeit' ) as $name => $column ) {
            if ( isset( $input[ $name ] ) ) {
                $data[ $column ] = trim( $input[ $name ] ) . ':00';
            }
        }

        $slot       = $data + (array) $row;
        $gruppe_id  = isset( $slot['gruppe_id'] ) ? (int) $slot['gruppe_id'] : 0;
        $trainer_id = isset( $slot['trainer_id'] ) ? (int) $slot['trainer_id'] : 0;

        if ( ! $this->sportstaetten->get( (int) $slot['sportstaette_id'] ) ) {
            return self::not_found( 'Sportstätte', $slot['sportstaette_id'] );
        }
        if ( ! empty( $data['gruppe_id'] ) && ! $this->gruppen->get( $gruppe_id ) ) {
            return self::not_found( 'Gruppe', $gruppe_id );
        }
        if ( ( isset( $data['startzeit'] ) || isset( $data['endzeit'] ) ) && $slot['startzeit'] >= $slot['endzeit'] ) {
            return self::invalid( __( 'Das Ende muss nach dem Beginn liegen.', 'turnverein' ) );
        }
        if ( $trainer_id && ( isset( $data['trainer_id'] ) || isset( $data['gruppe_id'] ) )
            && ! in_array( $trainer_id, array_map( 'intval', $this->gruppen->get_trainer_ids( $gruppe_id ) ), true ) ) {
            if ( isset( $data['trainer_id'] ) ) {
                return self::invalid( __( 'Der Trainer ist der Gruppe dieser Trainingszeit nicht zugeordnet.', 'turnverein' ) );
            }
            $data['trainer_id'] = 0;
        }

        $id = self::save( $this->trainingszeiten, $row, $data );
        if ( ! $id ) {
            return self::not_saved();
        }

        $slots    = $this->slots();
        $saved    = self::find( $slots, $id );
        $overlaps = array();
        foreach ( $slots as $other ) {
            if ( $other['id'] !== $id && $other['facility_id'] === $saved['facility_id'] && $other['weekday'] === $saved['weekday']
                && $other['start'] < $saved['end'] && $other['end'] > $saved['start'] ) {
                $overlaps[] = $other;
            }
        }
        return array(
            'training_time' => $saved,
            'overlaps'      => $overlaps,
        );
    }

    /** All training times as ability output, by facility (admin order), weekday and time. */
    private function slots() {
        $positions = array_flip( wp_list_pluck( $this->sportstaetten->get_all(), 'id' ) );
        $map       = $this->gruppen->get_trainer_map();
        $sorted    = array();

        foreach ( $this->trainingszeiten->get_all_with_details() as $row ) {
            if ( ! isset( $positions[ $row->sportstaette_id ] ) ) {
                continue;
            }

            // Slots of groups that were deleted by older versions still have the ID of the group.
            $gruppe_id  = null === $row->gruppe_name ? 0 : (int) $row->gruppe_id;
            $trainers   = isset( $map[ $gruppe_id ] ) ? $map[ $gruppe_id ] : array();
            $trainer_id = isset( $trainers[ (int) $row->trainer_id ] ) ? (int) $row->trainer_id : 0;
            if ( $trainer_id ) {
                $trainers = array( $trainer_id => $trainers[ $trainer_id ] );
            }

            $key            = sprintf( '%06d-%d-%s-%011d', $positions[ $row->sportstaette_id ], $row->wochentag, $row->startzeit, $row->id );
            $sorted[ $key ] = array(
                'id'          => (int) $row->id,
                'facility_id' => (int) $row->sportstaette_id,
                'facility'    => self::text( $row->sportstaette_name ),
                'weekday'     => isset( Turnverein_Trainingszeiten::$wochentage[ $row->wochentag ] ) ? Turnverein_Trainingszeiten::$wochentage[ $row->wochentag ] : '',
                'start'       => substr( $row->startzeit, 0, 5 ),
                'end'         => substr( $row->endzeit, 0, 5 ),
                'group_id'    => $gruppe_id,
                'group'       => $gruppe_id ? self::text( $row->gruppe_name ) : '',
                'trainer_id'  => $trainer_id,
                'trainers'    => self::references( $trainers ),
                'note'        => self::text( $row->notiz ),
            );
        }

        ksort( $sorted, SORT_STRING );
        return array_values( $sorted );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Submitted fields as database columns. Values the repositories would change silently are an error.
     *
     * @param array    $input    Submitted fields.
     * @param array    $fields   Field names => columns.
     * @param string[] $required Fields that must not be empty.
     * @return array|WP_Error
     */
    private static function values( $input, $fields, $required ) {
        $data   = array();
        $errors = array();
        foreach ( $fields as $name => $column ) {
            if ( ! array_key_exists( $name, $input ) ) {
                continue;
            }

            $value = $input[ $name ];
            $valid = true;
            if ( 'image_id' === $name ) {
                $valid = ! $value || wp_attachment_is_image( (int) $value );
            } elseif ( 'email' === $name ) {
                $value = trim( $value );
                $valid = '' === $value || ( is_email( $value ) && sanitize_email( $value ) === $value );
            } elseif ( is_string( $value ) ) {
                $clean = sanitize_textarea_field( $value );
                $valid = self::plain( $clean ) === self::plain( $value ) && ( '' !== $clean || ! in_array( $name, $required, true ) );
            }

            if ( ! $valid ) {
                /* translators: %s: field name. */
                $errors[] = sprintf( __( 'Der Wert für „%s“ ist ungültig.', 'turnverein' ), $name );
            }
            $data[ $column ] = $value;
        }
        return $errors ? self::invalid( implode( ' ', $errors ) ) : $data;
    }

    /**
     * Creates an entry or changes the given columns of an existing one.
     *
     * @param object      $repo Repository.
     * @param object|null $row  Current entry, null creates a new one.
     * @param array       $data Columns.
     * @return int ID, 0 on failure.
     */
    private static function save( $repo, $row, $data ) {
        if ( ! $row ) {
            return (int) $repo->create( $data );
        }
        // The repositories always write all columns.
        return false === $repo->update( (int) $row->id, $data + (array) $row ) ? 0 : (int) $row->id;
    }

    /** Text without entities and with single spaces, for comparing. */
    private static function plain( $text ) {
        return trim( preg_replace( '/[\r\n\t ]+/', ' ', self::text( $text ) ) );
    }

    /** Stored text as plain text; sanitizing turns a single "<" into an entity. */
    private static function text( $text ) {
        return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
    }

    private static function reference( $id, $name ) {
        return array(
            'id'   => (int) $id,
            'name' => self::text( $name ),
        );
    }

    /** Map of ID => name as a list. */
    private static function references( $map ) {
        return array_map( array( __CLASS__, 'reference' ), array_keys( $map ), array_values( $map ) );
    }

    /** Entry with an ID, null if there is none. */
    private static function find( $items, $id ) {
        $found = self::filter( $items, 'id', $id );
        return $found ? $found[0] : null;
    }

    private static function filter( $items, $key, $value ) {
        return array_values( wp_list_filter( $items, array( $key => $value ) ) );
    }

    /** Whether one of the fields contains the search text, ignoring case and accents. */
    private static function matches( $input, $item, $fields ) {
        $search = isset( $input['search'] ) ? self::plain( $input['search'] ) : '';
        if ( '' === $search ) {
            return true;
        }
        foreach ( $fields as $field ) {
            // German rules: "grosse" finds "Große", "Joerg" finds "Jörg".
            if ( false !== stripos( remove_accents( self::plain( $item[ $field ] ), 'de_DE' ), remove_accents( $search, 'de_DE' ) ) ) {
                return true;
            }
        }
        return false;
    }

    private static function page( $key, $items, $input ) {
        $per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : ( 'training_times' === $key ? 100 : 20 );
        $page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
        return array(
            $key    => array_slice( $items, ( $page - 1 ) * $per_page, $per_page ),
            'total' => count( $items ),
        );
    }

    private static function not_found( $type, $id ) {
        /* translators: 1: kind of entry, 2: ID. */
        return new WP_Error( 'turnverein_not_found', sprintf( __( '%1$s mit der ID %2$d nicht gefunden.', 'turnverein' ), $type, $id ) );
    }

    private static function invalid( $message ) {
        return new WP_Error( 'turnverein_invalid', $message );
    }

    private static function not_saved() {
        return new WP_Error( 'turnverein_not_saved', __( 'Die Änderung konnte nicht gespeichert werden (Datenbankfehler).', 'turnverein' ) );
    }

    // -------------------------------------------------------------------------
    // Schemas
    // -------------------------------------------------------------------------

    private static function id_schema( $description ) {
        return array(
            'type'        => 'integer',
            'minimum'     => 1,
            'description' => $description,
        );
    }

    /** Text with the length of the database column. */
    private static function text_schema( $length, $description = '' ) {
        $schema = array(
            'type'      => 'string',
            'maxLength' => $length,
        );
        return $description ? $schema + array( 'description' => $description ) : $schema;
    }

    private static function number_schema( $maximum, $description ) {
        return array(
            'type'        => 'integer',
            'minimum'     => 0,
            'maximum'     => $maximum,
            'description' => $description,
        );
    }

    private static function weekday_schema() {
        return array(
            'type' => 'string',
            'enum' => array_values( Turnverein_Trainingszeiten::$wochentage ),
        );
    }

    private static function paging( $per_page = 20 ) {
        return array(
            'page'     => array(
                'type'    => 'integer',
                'minimum' => 1,
                'default' => 1,
            ),
            'per_page' => array(
                'type'    => 'integer',
                'minimum' => 1,
                'maximum' => 100,
                'default' => $per_page,
            ),
        );
    }

    private static function list_output( $key, $item ) {
        return array(
            $key    => array(
                'type'  => 'array',
                'items' => $item,
            ),
            'total' => array(
                'type'        => 'integer',
                'description' => 'Number of matching entries on all pages.',
            ),
        );
    }

    private static function facility_input() {
        return array(
            'name'        => self::text_schema( 255 ),
            'street'      => self::text_schema( 255, 'Street and house number.' ),
            'postcode'    => self::text_schema( 10 ),
            'city'        => self::text_schema( 100 ),
            'capacity'    => self::number_schema( 1000000, 'Number of people, 0: not specified.' ),
            'description' => self::text_schema( 10000, 'Plain text with line breaks. Can be shown on the website.' ),
        );
    }

    private static function trainer_input() {
        return array(
            'first_name' => self::text_schema( 100 ),
            'last_name'  => self::text_schema( 100 ),
            'email'      => self::text_schema( 255 ),
            'phone'      => self::text_schema( 50, 'Shown on the website with the groups and training times of the trainer.' ),
            'sport'      => self::text_schema( 255, 'Sport or department, internal.' ),
            'license'    => self::text_schema( 100, 'License or qualification, internal.' ),
            'image_id'   => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'ID of an image in the media library. 0 removes the picture; the image stays in the media library.',
            ),
        );
    }

    private static function group_input( $trainers ) {
        $age = array(
            'type'        => array( 'integer', 'null' ),
            'minimum'     => 0,
            'maximum'     => 120,
            'description' => 'In years, null: no limit.',
        );
        return array(
            'name'        => self::text_schema( 255 ),
            'min_age'     => $age,
            'max_age'     => $age,
            'max_members' => self::number_schema( 1000000, '0: not specified.' ),
            'description' => self::text_schema( 10000, 'Plain text, internal.' ),
            'trainer_ids' => array(
                'type'        => 'array',
                'items'       => self::id_schema( 'Trainer ID from turnverein/trainers-query.' ),
                'description' => $trainers,
            ),
        );
    }

    private static function slot_input() {
        $time = array(
            'type'        => 'string',
            'pattern'     => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
            'description' => '24-hour time HH:MM, e.g. 17:30.',
        );
        return array(
            'facility_id' => self::id_schema( 'Facility ID from turnverein/facilities-query.' ),
            'weekday'     => self::weekday_schema(),
            'start'       => $time,
            'end'         => $time,
            'group_id'    => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'Group ID from turnverein/groups-query, 0: free slot.',
            ),
            'trainer_id'  => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'Only if a single trainer of the group leads this training time. 0: all trainers of the group.',
            ),
            'note'        => self::text_schema( 255, 'Shown on the website, e.g. "Halle 2". For a free slot it replaces the text "Freier Slot".' ),
        );
    }

    private static function references_schema() {
        return array(
            'type'  => 'array',
            'items' => array(
                'type'       => 'object',
                'properties' => array(
                    'id'   => array( 'type' => 'integer' ),
                    'name' => array( 'type' => 'string' ),
                ),
            ),
        );
    }

    private static function facility_schema() {
        $text = array( 'type' => 'string' );
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'             => array( 'type' => 'integer' ),
                'name'           => $text,
                'street'         => $text,
                'postcode'       => $text,
                'city'           => $text,
                'capacity'       => array(
                    'type'        => 'integer',
                    'description' => '0: not specified.',
                ),
                'description'    => $text,
                'training_times' => array(
                    'type'        => 'integer',
                    'description' => 'Number of training times.',
                ),
            ),
        );
    }

    private static function trainer_schema() {
        $text = array( 'type' => 'string' );
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'         => array( 'type' => 'integer' ),
                'first_name' => $text,
                'last_name'  => $text,
                'email'      => $text,
                'phone'      => $text,
                'sport'      => $text,
                'license'    => $text,
                'image_id'   => array(
                    'type'        => 'integer',
                    'description' => '0: no picture, the default image is shown.',
                ),
                'image_url'  => $text,
                'groups'     => self::references_schema(),
            ),
        );
    }

    private static function group_schema() {
        $age = array(
            'type'        => array( 'integer', 'null' ),
            'description' => 'In years, null: no limit.',
        );
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'             => array( 'type' => 'integer' ),
                'name'           => array( 'type' => 'string' ),
                'min_age'        => $age,
                'max_age'        => $age,
                'max_members'    => array(
                    'type'        => 'integer',
                    'description' => '0: not specified.',
                ),
                'description'    => array( 'type' => 'string' ),
                'trainers'       => self::references_schema(),
                'training_times' => self::slots_schema( 'Weekly training times.' ),
            ),
        );
    }

    private static function slots_schema( $description ) {
        return array(
            'type'        => 'array',
            'items'       => self::slot_schema(),
            'description' => $description,
        );
    }

    private static function slot_schema() {
        $text = array( 'type' => 'string' );
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'          => array( 'type' => 'integer' ),
                'facility_id' => array( 'type' => 'integer' ),
                'facility'    => $text,
                'weekday'     => $text,
                'start'       => $text,
                'end'         => $text,
                'group_id'    => array(
                    'type'        => 'integer',
                    'description' => '0: free slot without a group.',
                ),
                'group'       => $text,
                'trainer_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The trainer selected for this training time, 0: all trainers of the group.',
                ),
                'trainers'    => self::references_schema() + array( 'description' => 'The trainers shown in the schedule.' ),
                'note'        => $text,
            ),
        );
    }
}
