<?php 

	class Dashboard extends Controllers{
		public function __construct()
		{
			parent::__construct();
			$this->requireLogin(); // Fase D1: guard estandar con exit
			getPermisos(MenuMap::MOD_DASHBOARD); // Fase D2: constante compartida
		}

		public function index()
		{
			$this->requirePermiso('r');
			$data['page_id'] = 2;
			$data['page_tag'] = "Dashboard - Main";
			$data['page_title'] = "Dashboard - Main";
			$data['page_name'] = "dashboard";
			$data['page_functions_js'] = "functions_dashboard.js";
			$data['header'] = [
			    'icon' => 'fas fa-tachometer-alt',
			    'title' => 'Dashboard',
			    'sub' => 'Panel principal del sistema'
			];
			$this->views->getView($this,"dashboard",$data);
		}

	}
 ?>