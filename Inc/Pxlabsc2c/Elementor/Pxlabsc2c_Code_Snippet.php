<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Code with its file name and language
 */
class Pxlabsc2c_Code_Snippet extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_code_snippet';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Code Snippet', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-code';
	}

	const LANGUAGES = array(
		'markup'     => 'Markup',
		'html'       => 'HTML',
		'css'        => 'CSS',
		'javascript' => 'JavaScript',
		'typescript' => 'TypeScript',
		'php'        => 'PHP',
		'python'     => 'Python',
		'ruby'       => 'Ruby',
		'sass'       => 'Sass',
		'scss'       => 'SCSS',
		'sql'        => 'SQL',
		'bash'       => 'Bash',
		'c'          => 'C',
		'cpp'        => 'C++',
		'csharp'     => 'C#',
		'go'         => 'Go',
		'java'       => 'Java',
		'kotlin'     => 'Kotlin',
		'objectivec' => 'Objective-C',
		'swift'      => 'Swift',
		'vbnet'      => 'VB.Net',
	);

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->section(
			'code_section',
			$this->get_title(),
			array(
				'file_name'    => array(
					'label'   => esc_html__( 'File Name', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => 'index.js',
				),
				'language'     => array(
					'label'   => esc_html__( 'Language', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'javascript',
					'options' => self::LANGUAGES,
				),
				'code_snippet' => array(
					'label'   => esc_html__( 'Code', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXTAREA,
					'default' => 'console.log("Hello World");',
					'rows'    => 10,
				),
			)
		);
		$this->button_sections( esc_html__( 'Copy Code', 'copy-to-clipboard' ) );
		$this->box_style_section( '.pxlabsc2c_code' );
	}

	/**
	 * Output
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$language = isset( self::LANGUAGES[ $settings['language'] ] ) ? $settings['language'] : 'markup';
		// Not esc_html(): it would show "&lt;" in the code as "<".
		$code = htmlspecialchars( $settings['code_snippet'], ENT_QUOTES, 'UTF-8' );

		$this->output(
			'<div class="pxlabsc2c_widget pxlabsc2c_code"><div class="pxlabsc2c_code_head"><span>' . $this->inline( $settings['file_name'] ) . '</span><span>' . esc_html( self::LANGUAGES[ $language ] ) . '</span></div>' .
			'<pre class="pxlabsc2c_own"><code class="language-' . esc_attr( $language ) . '">' . $code . '</code></pre>' . $this->button( array( 'text' => $settings['code_snippet'] ) ) . '</div>'
		);
	}
}
