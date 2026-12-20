<?php
/**
 * Plugin Name: Action Scheduler (harness placeholder)
 * Description: WooCommerce's bundled Action Scheduler is built into release packages; the GitHub source tag does not include it. This file implements the documented `as_*` API surface on top of a WordPress option so WooCommerce's scheduling code paths run instead of fataling. Queued actions are recorded, never executed: the harness has no cron and makes no claim that background jobs run.
 * Version: 0.0.1
 * Author: VIRGOL harness
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'ACTION_SCHEDULER_VERSION' ) ) {
	return;
}

define( 'ACTION_SCHEDULER_VERSION', '0.0.1-harness' );

if ( ! function_exists( 'as_queue_option' ) ) {
	/**
	 * Returns the queue store, initialising it on first use.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function as_queue_option() {
		$queue = get_option( 'virgol_harness_action_scheduler', array() );
		return is_array( $queue ) ? $queue : array();
	}
}

if ( ! function_exists( 'as_save_queue' ) ) {
	/**
	 * Persists the queue.
	 *
	 * @param array<int, array<string, mixed>> $queue Queue.
	 * @return void
	 */
	function as_save_queue( array $queue ) {
		update_option( 'virgol_harness_action_scheduler', $queue, false );
	}
}

if ( ! function_exists( 'as_schedule_single_action' ) ) {
	/**
	 * Schedules a one-off action.
	 *
	 * @param int    $timestamp When to run.
	 * @param string $hook      Hook name.
	 * @param array  $args      Arguments.
	 * @param string $group     Group.
	 * @param bool   $unique    Whether the action must be unique.
	 * @param int    $priority  Priority.
	 * @return int Action id.
	 */
	function as_schedule_single_action( $timestamp, $hook, $args = array(), $group = '', $unique = false, $priority = 10 ) {
		$queue = as_queue_option();
		$id    = (int) get_option( 'virgol_harness_action_scheduler_next_id', 1 );
		update_option( 'virgol_harness_action_scheduler_next_id', $id + 1, false );

		$queue[ $id ] = array(
			'hook'      => (string) $hook,
			'args'      => (array) $args,
			'group'     => (string) $group,
			'timestamp' => (int) $timestamp,
			'recurring' => false,
			'priority'  => (int) $priority,
			'status'    => 'pending',
		);
		as_save_queue( $queue );

		return $id;
	}
}

if ( ! function_exists( 'as_schedule_recurring_action' ) ) {
	/**
	 * Schedules a recurring action.
	 *
	 * @param int    $timestamp When to first run.
	 * @param int    $interval  Interval in seconds.
	 * @param string $hook      Hook name.
	 * @param array  $args      Arguments.
	 * @param string $group     Group.
	 * @param bool   $unique    Unique flag.
	 * @param int    $priority  Priority.
	 * @return int Action id.
	 */
	function as_schedule_recurring_action( $timestamp, $interval, $hook, $args = array(), $group = '', $unique = false, $priority = 10 ) {
		$id    = as_schedule_single_action( $timestamp, $hook, $args, $group, $unique, $priority );
		$queue = as_queue_option();

		if ( isset( $queue[ $id ] ) ) {
			$queue[ $id ]['recurring'] = true;
			$queue[ $id ]['interval']  = (int) $interval;
			as_save_queue( $queue );
		}

		return $id;
	}
}

if ( ! function_exists( 'as_schedule_cron_action' ) ) {
	/**
	 * Schedules a cron-expression action.
	 *
	 * @param int    $timestamp When to first run.
	 * @param string $cron      Cron expression.
	 * @param string $hook      Hook name.
	 * @param array  $args      Arguments.
	 * @param string $group     Group.
	 * @param bool   $unique    Unique flag.
	 * @param int    $priority  Priority.
	 * @return int Action id.
	 */
	function as_schedule_cron_action( $timestamp, $cron, $hook, $args = array(), $group = '', $unique = false, $priority = 10 ) {
		return as_schedule_single_action( $timestamp, $hook, $args, $group, $unique, $priority );
	}
}

if ( ! function_exists( 'as_enqueue_async_action' ) ) {
	/**
	 * Queues an action to run as soon as possible.
	 *
	 * @param string $hook     Hook name.
	 * @param array  $args     Arguments.
	 * @param string $group    Group.
	 * @param bool   $unique   Unique flag.
	 * @param int    $priority Priority.
	 * @return int Action id.
	 */
	function as_enqueue_async_action( $hook, $args = array(), $group = '', $unique = false, $priority = 10 ) {
		return as_schedule_single_action( time(), $hook, $args, $group, $unique, $priority );
	}
}

if ( ! function_exists( 'as_next_scheduled_action' ) ) {
	/**
	 * Returns the next scheduled timestamp for a hook.
	 *
	 * @param string $hook  Hook name.
	 * @param array  $args  Arguments.
	 * @param string $group Group.
	 * @return int|false
	 */
	function as_next_scheduled_action( $hook, $args = null, $group = '' ) {
		$next = false;

		foreach ( as_queue_option() as $action ) {
			if ( $action['hook'] !== $hook || 'pending' !== $action['status'] ) {
				continue;
			}
			if ( null !== $args && $action['args'] !== (array) $args ) {
				continue;
			}
			if ( '' !== $group && $action['group'] !== $group ) {
				continue;
			}
			if ( false === $next || $action['timestamp'] < $next ) {
				$next = (int) $action['timestamp'];
			}
		}

		return $next;
	}
}

if ( ! function_exists( 'as_has_scheduled_action' ) ) {
	/**
	 * Whether an action is already scheduled.
	 *
	 * @param string $hook  Hook name.
	 * @param array  $args  Arguments.
	 * @param string $group Group.
	 * @return bool
	 */
	function as_has_scheduled_action( $hook, $args = null, $group = '' ) {
		return false !== as_next_scheduled_action( $hook, $args, $group );
	}
}

if ( ! function_exists( 'as_unschedule_action' ) ) {
	/**
	 * Removes pending actions for a hook.
	 *
	 * @param string $hook  Hook name.
	 * @param array  $args  Arguments.
	 * @param string $group Group.
	 * @return void
	 */
	function as_unschedule_action( $hook, $args = null, $group = '' ) {
		$queue = as_queue_option();

		foreach ( $queue as $id => $action ) {
			if ( $action['hook'] !== $hook ) {
				continue;
			}
			if ( null !== $args && $action['args'] !== (array) $args ) {
				continue;
			}
			if ( '' !== $group && $action['group'] !== $group ) {
				continue;
			}
			$queue[ $id ]['status'] = 'unscheduled';
		}

		as_save_queue( $queue );
	}
}

if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
	/**
	 * Removes every pending action for a hook.
	 *
	 * @param string $hook  Hook name.
	 * @param array  $args  Arguments.
	 * @param string $group Group.
	 * @return void
	 */
	function as_unschedule_all_actions( $hook = '', $args = null, $group = '' ) {
		$queue = as_queue_option();

		foreach ( $queue as $id => $action ) {
			if ( '' !== $hook && $action['hook'] !== $hook ) {
				continue;
			}
			$queue[ $id ]['status'] = 'unscheduled';
		}

		as_save_queue( $queue );
	}
}

if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
	/**
	 * Queries scheduled actions.
	 *
	 * @param array  $query Query arguments.
	 * @param string $output Output type.
	 * @return array
	 */
	function as_get_scheduled_actions( $query = array(), $output = 'OBJECT' ) {
		$hook   = isset( $query['hook'] ) ? (string) $query['hook'] : '';
		$status = isset( $query['status'] ) ? (string) $query['status'] : '';
		$found  = array();

		foreach ( as_queue_option() as $id => $action ) {
			if ( '' !== $hook && $action['hook'] !== $hook ) {
				continue;
			}
			if ( '' !== $status && $action['status'] !== $status ) {
				continue;
			}
			$found[ $id ] = $action;
		}

		return 'ids' === $output ? array_keys( $found ) : $found;
	}
}

if ( ! function_exists( 'as_get_datetime_object' ) ) {
	/**
	 * Parses a date into a DateTime object.
	 *
	 * @param string $date_string Date.
	 * @param string $timezone    Timezone.
	 * @return DateTime
	 */
	function as_get_datetime_object( $date_string = 'now', $timezone = 'UTC' ) {
		return new DateTime( $date_string, new DateTimeZone( $timezone ) );
	}
}

if ( ! class_exists( 'ActionScheduler_Store' ) ) {
	/**
	 * Action status vocabulary from Action Scheduler's store.
	 */
	class ActionScheduler_Store {

		const STATUS_COMPLETE   = 'complete';
		const STATUS_PENDING    = 'pending';
		const STATUS_RUNNING    = 'in-progress';
		const STATUS_FAILED     = 'failed';
		const STATUS_CANCELED   = 'canceled';
		const STATUS_PAST_DUE   = 'past-due';

		/**
		 * The store is never instantiated in the harness; the class exists because
		 * WooCommerce refers to its status constants.
		 *
		 * @return self
		 */
		public static function instance() {
			return new self();
		}
	}
}
