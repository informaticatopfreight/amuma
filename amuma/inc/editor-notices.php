<?php
/**
 * Avisos en el editor de las páginas cuyo contenido lo pone el tema (portada, Actualidad,
 * Asociación, Servicios, Hazte socio, Actividades, Contacto), para que nadie escriba ahí
 * pensando que saldrá en la web.
 *
 * @package amuma
 */

defined( 'ABSPATH' ) || exit;

function amuma_editor_notice_text( $post ) {
	if ( ! $post || 'page' !== $post->post_type ) {
		return '';
	}
	$custom = admin_url( 'customize.php?autofocus[panel]=amuma' );

	if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return array(
			'msg'   => __( 'Esta es la PORTADA. Su diseño lo monta el tema y lo que escribas aquí no se muestra. Los textos (título grande, botones, cinta de palabras, Quiénes somos, cifras, Súmate al lazo, contacto) se cambian en Apariencia → Personalizar → AMUMA. Las noticias del carrusel salen solas de Entradas.', 'amuma' ),
			'label' => __( 'Abrir Personalizar → AMUMA', 'amuma' ),
			'url'   => $custom,
		);
	}
	if ( (int) get_option( 'page_for_posts' ) === (int) $post->ID ) {
		return array(
			'msg'   => __( 'Esta página muestra automáticamente el listado de noticias (Actualidad). No hace falta escribir nada aquí: para añadir una noticia usa Entradas → ★ Nueva noticia (fácil).', 'amuma' ),
			'label' => __( 'Nueva noticia', 'amuma' ),
			'url'   => admin_url( 'edit.php?page=amuma-nueva-noticia' ),
		);
	}
	if ( in_array( $post->post_name, array( 'asociacion', 'servicios', 'hazte-socio', 'actividades', 'contacto' ), true ) ) {
		return array(
			'msg'   => __( 'Esta página tiene un diseño propio del tema y lo que escribas aquí no se muestra. Los teléfonos, el email, la dirección, el horario y las redes se cambian en Apariencia → Personalizar → AMUMA → Contacto y redes. El resto de textos (equipo, servicios, cuotas, actividades fijas) está en el archivo inc/content.php del tema.', 'amuma' ),
			'label' => __( 'Abrir Personalizar → AMUMA', 'amuma' ),
			'url'   => $custom,
		);
	}
	return '';
}

add_action(
	'enqueue_block_editor_assets',
	function () {
		$notice = amuma_editor_notice_text( get_post() );
		if ( ! $notice ) {
			return;
		}
		wp_add_inline_script(
			'wp-notices',
			sprintf(
				'wp.domReady(function(){wp.data.dispatch("core/notices").createNotice("warning",%s,{isDismissible:false,actions:[{label:%s,url:%s}]});});',
				wp_json_encode( $notice['msg'] ),
				wp_json_encode( $notice['label'] ),
				wp_json_encode( $notice['url'] )
			),
			'after'
		);
	}
);

// Editor clásico (por si alguien lo usa).
add_action(
	'edit_form_after_title',
	function ( $post ) {
		$notice = amuma_editor_notice_text( $post );
		if ( $notice ) {
			printf( '<div class="notice notice-warning inline"><p>%s</p><p><a class="button" href="%s">%s</a></p></div>', esc_html( $notice['msg'] ), esc_url( $notice['url'] ), esc_html( $notice['label'] ) );
		}
	}
);
