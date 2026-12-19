<?php
if (!defined('ABSPATH')) exit;
use Elementor\Controls_Manager;

class MPChat_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'mp-chat'; }
    public function get_title() { return 'AcuiBoot (mp-Chat)'; }
    public function get_icon() { return 'eicon-comments'; }
    public function get_categories() { return array('general'); }
    public function get_keywords() { return array('chat', 'acuiboot', 'mp-chat', 'acuisuite', 'ayuda'); }
    protected function is_dynamic_content(): bool { return true; }
    protected function register_controls() {
        $this->start_controls_section('mpc', array('label' => 'AcuiBoot'));
        $this->add_control('modo', array('label' => 'Cómo se ve', 'type' => Controls_Manager::SELECT, 'default' => 'caja', 'options' => array('caja' => 'Chat abierto dentro de la página', 'boton' => 'Botón que abre el chat', 'flotante' => 'AcuiBoot flotante en la esquina')));
        $this->add_control('programa', array('label' => 'Programa', 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array('' => 'Que el visitante escoja', 'fish' => 'AcuiSoft Fish', 'suite' => 'AcuiSuite')));
        $this->add_control('texto', array('label' => 'Texto del botón', 'type' => Controls_Manager::TEXT, 'default' => 'Chatea con nosotros', 'condition' => array('modo' => 'boton')));
        $this->add_control('alto', array('label' => 'Alto (px)', 'type' => Controls_Manager::NUMBER, 'default' => 560, 'min' => 380, 'max' => 900, 'condition' => array('modo' => 'caja')));
        $this->add_control('pos', array('label' => 'Lugar', 'type' => Controls_Manager::SELECT, 'default' => 'der', 'options' => array('der' => 'Derecha', 'izq' => 'Izquierda'), 'condition' => array('modo' => 'flotante')));
        $this->add_control('globo', array('label' => 'Texto del globito', 'type' => Controls_Manager::TEXT, 'default' => '¿Te ayudo?', 'condition' => array('modo' => 'flotante')));
        $this->add_control('color', array('label' => 'Color del encabezado', 'type' => Controls_Manager::COLOR, 'default' => '', 'condition' => array('modo!' => 'boton')));
        $this->end_controls_section();
    }
    protected function render() {
        echo mpchat_incrustado($this->get_settings_for_display());   // phpcs:ignore WordPress.Security.EscapeOutput
    }
}
