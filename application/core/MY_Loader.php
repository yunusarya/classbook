<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Loader dengan sistem layout sederhana: view dapat memanggil
 * $this->extend('layouts/x'), $this->section('content') ... $this->endSection(),
 * dan layout memakai $this->renderSection('content') serta $this->include('layouts/_head').
 */
class MY_Loader extends CI_Loader
{
	protected $cb_layout = null;
	protected $cb_sections = array();
	protected $cb_open = array();
	protected $cb_depth = 0;

	public function view($view, $vars = array(), $return = FALSE)
	{
		$outer = $this->cb_layout;
		$this->cb_layout = null;
		$this->cb_depth++;
		$out = parent::view($view, $vars, TRUE);
		while ($this->cb_layout !== null) {
			$layout = $this->cb_layout;
			$this->cb_layout = null;
			$out = parent::view($layout, array(), TRUE);
		}
		$this->cb_depth--;
		$this->cb_layout = $outer;
		if ($this->cb_depth === 0) {
			$this->cb_sections = array();
		}
		if ($return) {
			return $out;
		}
		get_instance()->output->append_output($out);
		return $this;
	}

	public function extend($layout)
	{
		$this->cb_layout = $layout;
		return '';
	}

	public function section($name)
	{
		$this->cb_open[] = $name;
		ob_start();
		return '';
	}

	public function endSection()
	{
		$name = array_pop($this->cb_open);
		$this->cb_sections[$name] = ob_get_clean();
		return '';
	}

	public function renderSection($name)
	{
		return isset($this->cb_sections[$name]) ? $this->cb_sections[$name] : '';
	}

	/** Sisipkan view parsial (hasilnya langsung dicetak). */
	public function include($view)
	{
		$saved = $this->cb_layout;
		$out = $this->view($view, array(), TRUE);
		$this->cb_layout = $saved;
		echo $out;
		return '';
	}
}
