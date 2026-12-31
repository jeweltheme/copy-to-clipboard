<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A table of comma separated values. Each cell can be copied.
 */
class Pxlabsc2c_Table extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_table';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Table', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->section(
			'table_section',
			$this->get_title(),
			array(
				'is_horizontal' => array(
					'label'       => esc_html__( 'Headings on the Side', 'copy-to-clipboard' ),
					'description' => esc_html__( 'For comparing a few things with many properties.', 'copy-to-clipboard' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => 'yes',
				),
				'copy_content'  => array(
					'label'       => esc_html__( 'Comma Separated Values', 'copy-to-clipboard' ),
					'description' => esc_html__( 'The first line has the headings. Put values that hold a comma in "quotes".', 'copy-to-clipboard' ),
					'type'        => Controls_Manager::TEXTAREA,
					'rows'        => 10,
					'default'     => "Plan, Price, Sites, Support\nStarter, $29, 1, Email\nBusiness, $79, 10, Email and chat\nAgency, $199, 100, Priority",
				),
			)
		);
		$this->button_sections( esc_html__( 'Copy Table', 'copy-to-clipboard' ) );
		$this->box_style_section( 'table' );
	}

	/**
	 * Output
	 */
	protected function render() {
		$csv  = trim( $this->get_settings_for_display( 'copy_content' ) );
		$rows = array();
		foreach ( preg_split( '/\R/', $csv, -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			// A quote counts only right after the comma, so ", " becomes ",".
			$rows[] = array_map( 'trim', str_getcsv( preg_replace( '/,\s+/', ',', $line ), ',', '"', '' ) );
		}
		if ( ! $rows ) {
			return;
		}
		$headings = array_shift( $rows );
		$html     = '';

		if ( 'yes' === $this->get_settings_for_display( 'is_horizontal' ) ) {
			foreach ( $headings as $i => $heading ) {
				$html .= '<tr><th scope="row">' . esc_html( $heading ) . '</th>';
				foreach ( $rows as $row ) {
					$html .= '<td>' . $this->inline( isset( $row[ $i ] ) ? $row[ $i ] : '' ) . '</td>';
				}
				$html .= '</tr>';
			}
		} else {
			$html = '<thead><tr><th scope="col">' . implode( '</th><th scope="col">', array_map( 'esc_html', $headings ) ) . '</th></tr></thead>';
			foreach ( $rows as $row ) {
				$html .= '<tr><td>' . implode( '</td><td>', array_map( array( $this, 'inline' ), array_pad( $row, count( $headings ), '' ) ) ) . '</td></tr>';
			}
		}
		$this->output( '<div class="pxlabsc2c_widget pxlabsc2c_table"><div class="pxlabsc2c_table_scroll"><table>' . $html . '</table></div>' . $this->button( array( 'text' => $csv ) ) . '</div>' );
	}
}
