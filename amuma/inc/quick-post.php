<?php
/**
 * "Nueva noticia": pantalla sencilla para publicar una noticia sin pelearse con el editor de bloques.
 * Título + fecha + texto + fotos → el tema monta la entrada: la primera foto es la portada
 * (imagen destacada) y el resto va en una galería con visor.
 *
 * Además, en el editor normal, cada entrada nueva empieza con un bloque de texto y otro de galería.
 *
 * @package amuma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menú: Entradas → Nueva noticia (y acceso directo en el Escritorio y en la barra superior).
 */
function amuma_quick_post_menu() {
	add_submenu_page(
		'edit.php',
		__( 'Nueva noticia', 'amuma' ),
		__( '★ Nueva noticia (fácil)', 'amuma' ),
		'publish_posts',
		'amuma-nueva-noticia',
		'amuma_quick_post_screen',
		1
	);
}
add_action( 'admin_menu', 'amuma_quick_post_menu' );

function amuma_quick_post_url() {
	return admin_url( 'edit.php?page=amuma-nueva-noticia' );
}

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( current_user_can( 'publish_posts' ) ) {
			$bar->add_node(
				array(
					'parent' => 'new-content',
					'id'     => 'amuma-nueva-noticia',
					'title'  => __( 'Noticia (fácil)', 'amuma' ),
					'href'   => amuma_quick_post_url(),
				)
			);
		}
	},
	80
);

add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'publish_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'amuma_quick_post_widget',
			__( 'Publicar una noticia', 'amuma' ),
			function () {
				echo '<p>' . esc_html__( 'Título, texto y fotos. El tema se encarga del resto.', 'amuma' ) . '</p>';
				printf( '<p><a class="button button-primary button-hero" href="%s">%s</a></p>', esc_url( amuma_quick_post_url() ), esc_html__( '+ Nueva noticia', 'amuma' ) );
			}
		);
	}
);

/**
 * Pantalla.
 */
function amuma_quick_post_screen() {
	if ( ! current_user_can( 'publish_posts' ) ) {
		return;
	}
	wp_enqueue_media();
	$done = isset( $_GET['hecho'] ) ? absint( $_GET['hecho'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap amuma-qp">
		<h1><?php esc_html_e( 'Nueva noticia', 'amuma' ); ?></h1>

		<?php if ( $done && get_post( $done ) ) : ?>
			<?php $p = get_post( $done ); ?>
			<div class="notice notice-success amuma-qp__ok">
				<p>
					<strong><?php echo 'publish' === $p->post_status ? esc_html__( '¡Noticia publicada!', 'amuma' ) : esc_html__( 'Noticia guardada como borrador.', 'amuma' ); ?></strong>
					«<?php echo esc_html( get_the_title( $p ) ); ?>»
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( get_permalink( $p ) ); ?>" target="_blank"><?php esc_html_e( 'Ver la noticia', 'amuma' ); ?></a>
					<a class="button" href="<?php echo esc_url( get_edit_post_link( $p ) ); ?>"><?php esc_html_e( 'Editar con el editor completo', 'amuma' ); ?></a>
					<a class="button" href="<?php echo esc_url( amuma_quick_post_url() ); ?>"><?php esc_html_e( 'Crear otra noticia', 'amuma' ); ?></a>
				</p>
			</div>
		<?php else : ?>

		<p class="amuma-qp__intro"><?php esc_html_e( 'Rellena los datos y añade las fotos. La primera foto será la portada de la noticia; las demás saldrán en una galería que se abre a pantalla completa.', 'amuma' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="amuma-qp__form">
			<input type="hidden" name="action" value="amuma_quick_post">
			<?php wp_nonce_field( 'amuma_quick_post', 'amuma_qp_nonce' ); ?>

			<div class="amuma-qp__card">
				<label class="amuma-qp__label" for="amuma-qp-title"><?php esc_html_e( '1. Título', 'amuma' ); ?></label>
				<input type="text" id="amuma-qp-title" name="title" class="amuma-qp__title" required placeholder="<?php esc_attr_e( 'Ej.: Mercadillo Solidario AMUMA', 'amuma' ); ?>">

				<label class="amuma-qp__label" for="amuma-qp-date"><?php esc_html_e( 'Fecha', 'amuma' ); ?></label>
				<input type="date" id="amuma-qp-date" name="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Déjala como está para publicarla hoy.', 'amuma' ); ?></p>
			</div>

			<div class="amuma-qp__card">
				<span class="amuma-qp__label"><?php esc_html_e( '2. Texto', 'amuma' ); ?></span>
				<?php
				wp_editor(
					'',
					'amuma_qp_text',
					array(
						'textarea_name' => 'text',
						'media_buttons' => false,
						'teeny'         => true,
						'textarea_rows' => 12,
						'quicktags'     => false,
						'tinymce'       => array(
							'toolbar1' => 'bold,italic,link,unlink,bullist,numlist,undo,redo',
						),
					)
				);
				?>
				<p class="description"><?php esc_html_e( 'Puedes pegar el texto desde Word o Facebook: se limpia solo. Deja una línea en blanco entre párrafos.', 'amuma' ); ?></p>
			</div>

			<div class="amuma-qp__card">
				<span class="amuma-qp__label"><?php esc_html_e( '3. Fotos', 'amuma' ); ?></span>
				<p><button type="button" class="button button-secondary button-hero" id="amuma-qp-add"><?php esc_html_e( '+ Añadir fotos', 'amuma' ); ?></button></p>
				<p class="description"><?php esc_html_e( 'Puedes elegir varias a la vez (o arrastrarlas desde tu ordenador). Arrastra las miniaturas para cambiar el orden; la primera es la portada.', 'amuma' ); ?></p>
				<ul class="amuma-qp__photos" id="amuma-qp-photos"></ul>
				<input type="hidden" name="photos" id="amuma-qp-ids" value="">
			</div>

			<p class="amuma-qp__actions">
				<button type="submit" name="status" value="publish" class="button button-primary button-hero"><?php esc_html_e( 'Publicar noticia', 'amuma' ); ?></button>
				<button type="submit" name="status" value="draft" class="button button-hero"><?php esc_html_e( 'Guardar como borrador', 'amuma' ); ?></button>
			</p>
		</form>
		<?php endif; ?>
	</div>

	<style>
		.amuma-qp { max-width: 900px; }
		.amuma-qp__intro { font-size: 15px; max-width: 70ch; }
		.amuma-qp__card { background: #fff; border: 1px solid #dcdcde; border-radius: 12px; padding: 22px 24px; margin: 18px 0; }
		.amuma-qp__label { display: block; font-size: 15px; font-weight: 600; margin: 0 0 10px; color: #2b0f22; }
		.amuma-qp__card .amuma-qp__label + input[type="date"], .amuma-qp__card input[type="date"] { margin-bottom: 4px; }
		.amuma-qp__title { width: 100%; font-size: 20px; padding: 10px 12px; margin-bottom: 18px; }
		.amuma-qp__photos { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; margin: 16px 0 0; }
		.amuma-qp__photos li { position: relative; margin: 0; aspect-ratio: 1; border-radius: 10px; overflow: hidden; background: #f0f0f1; cursor: grab; border: 2px solid transparent; }
		.amuma-qp__photos li:first-child { border-color: #e5267b; }
		.amuma-qp__photos li:first-child::after { content: "Portada"; position: absolute; left: 6px; top: 6px; background: #e5267b; color: #fff; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 99px; }
		.amuma-qp__photos img { width: 100%; height: 100%; object-fit: cover; display: block; }
		.amuma-qp__photos button { position: absolute; right: 6px; top: 6px; width: 26px; height: 26px; border-radius: 50%; border: 0; background: rgba(0,0,0,.65); color: #fff; cursor: pointer; line-height: 26px; padding: 0; }
		.amuma-qp__photos .is-dragging { opacity: .4; }
		.amuma-qp__actions .button-primary { background: #e5267b; border-color: #c4166a; }
		.amuma-qp__actions .button-primary:hover { background: #c4166a; }
		.amuma-qp__ok p { font-size: 15px; }
	</style>
	<script>
	( function () {
		var list = document.getElementById( 'amuma-qp-photos' );
		var input = document.getElementById( 'amuma-qp-ids' );
		var btn = document.getElementById( 'amuma-qp-add' );
		if ( ! list || ! btn ) return;
		var sync = function () {
			input.value = Array.prototype.map.call( list.children, function ( li ) { return li.dataset.id; } ).join( ',' );
		};
		var add = function ( att ) {
			if ( list.querySelector( '[data-id="' + att.id + '"]' ) ) return;
			var url = ( att.sizes && ( att.sizes.medium || att.sizes.thumbnail ) ) ? ( att.sizes.medium || att.sizes.thumbnail ).url : att.url;
			var li = document.createElement( 'li' );
			li.dataset.id = att.id;
			li.draggable = true;
			li.innerHTML = '<img alt="">' + '<button type="button" aria-label="Quitar">×</button>';
			li.querySelector( 'img' ).src = url;
			li.querySelector( 'button' ).addEventListener( 'click', function () { li.remove(); sync(); } );
			list.appendChild( li );
		};
		var frame;
		btn.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( { title: 'Fotos de la noticia', button: { text: 'Añadir a la noticia' }, multiple: 'add', library: { type: 'image' } } );
				frame.on( 'select', function () {
					frame.state().get( 'selection' ).each( function ( m ) { add( m.toJSON() ); } );
					sync();
				} );
			}
			frame.open();
		} );
		// Ordenar arrastrando
		var dragged = null;
		list.addEventListener( 'dragstart', function ( e ) { dragged = e.target.closest( 'li' ); if ( dragged ) dragged.classList.add( 'is-dragging' ); } );
		list.addEventListener( 'dragend', function () { if ( dragged ) dragged.classList.remove( 'is-dragging' ); dragged = null; sync(); } );
		list.addEventListener( 'dragover', function ( e ) {
			e.preventDefault();
			var over = e.target.closest( 'li' );
			if ( ! dragged || ! over || over === dragged ) return;
			var r = over.getBoundingClientRect();
			list.insertBefore( dragged, ( e.clientX - r.left ) > r.width / 2 ? over.nextSibling : over );
		} );
		document.querySelector( '.amuma-qp__form' ).addEventListener( 'submit', function ( e ) {
			sync();
			if ( window.tinymce && tinymce.get( 'amuma_qp_text' ) ) tinymce.get( 'amuma_qp_text' ).save();
		} );
	} )();
	</script>
	<?php
}

/**
 * Convierte el HTML del editor sencillo en bloques de WordPress.
 */
function amuma_html_to_blocks( $html ) {
	$html = wpautop( trim( (string) $html ) );
	// Limpieza de lo que trae Word/Facebook: estilos, clases, spans, divs.
	$html = preg_replace( '/\s(style|class|dir|lang|id|data-[\w-]+)="[^"]*"/i', '', $html );
	$html = preg_replace( '#</?(span|div|font|o:p)[^>]*>#i', '', $html );
	$html = wp_kses(
		$html,
		array(
			'p'      => array(),
			'br'     => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'h2'     => array(),
			'h3'     => array(),
		)
	);
	$blocks = array();
	if ( preg_match_all( '#<(p|ul|ol|h2|h3)>(.*?)</\1>#is', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $el ) {
			$tag   = strtolower( $el[1] );
			$inner = trim( $el[2] );
			if ( '' === trim( wp_strip_all_tags( $inner ) ) ) {
				continue;
			}
			if ( 'p' === $tag ) {
				$blocks[] = "<!-- wp:paragraph -->\n<p>{$inner}</p>\n<!-- /wp:paragraph -->";
			} elseif ( 'h2' === $tag || 'h3' === $tag ) {
				$attrs    = 'h3' === $tag ? ' {"level":3}' : '';
				$blocks[] = "<!-- wp:heading{$attrs} -->\n<{$tag} class=\"wp-block-heading\">{$inner}</{$tag}>\n<!-- /wp:heading -->";
			} else {
				$items = '';
				if ( preg_match_all( '#<li>(.*?)</li>#is', $inner, $li ) ) {
					foreach ( $li[1] as $item ) {
						$items .= "<!-- wp:list-item -->\n<li>" . trim( $item ) . "</li>\n<!-- /wp:list-item -->\n";
					}
				}
				$attrs    = 'ol' === $tag ? ' {"ordered":true}' : '';
				$blocks[] = "<!-- wp:list{$attrs} -->\n<{$tag} class=\"wp-block-list\">{$items}</{$tag}>\n<!-- /wp:list -->";
			}
		}
	}
	return $blocks;
}

function amuma_image_block( $id ) {
	$url = wp_get_attachment_image_url( $id, 'large' );
	$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
	return sprintf( '<!-- wp:image {"id":%1$d,"sizeSlug":"large","linkDestination":"none"} -->' . "\n" . '<figure class="wp-block-image size-large"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/></figure>' . "\n" . '<!-- /wp:image -->', $id, esc_url( $url ), esc_attr( $alt ) );
}

/**
 * Guarda la noticia.
 */
function amuma_quick_post_save() {
	if ( ! current_user_can( 'publish_posts' ) || ! isset( $_POST['amuma_qp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['amuma_qp_nonce'] ) ), 'amuma_quick_post' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'amuma' ) );
	}

	$title  = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$text   = isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- se limpia en amuma_html_to_blocks().
	$status = ( isset( $_POST['status'] ) && 'draft' === $_POST['status'] ) ? 'draft' : 'publish';
	$date   = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
	$photos = isset( $_POST['photos'] ) ? array_values( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['photos'] ) ) ) ) ) ) : array();
	$photos = array_values( array_filter( $photos, fn( $id ) => 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id ) ) );

	if ( '' === $title ) {
		wp_die( esc_html__( 'Falta el título de la noticia. Vuelve atrás y escríbelo.', 'amuma' ), '', array( 'back_link' => true ) );
	}

	$blocks = amuma_html_to_blocks( $text );
	$cover  = $photos ? $photos[0] : 0;
	$rest   = array_slice( $photos, 1 );
	if ( 1 === count( $rest ) ) {
		$blocks[] = amuma_image_block( $rest[0] );
	} elseif ( count( $rest ) > 1 ) {
		$blocks[] = "<!-- wp:gallery {\"linkTo\":\"none\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-default is-cropped\">" . implode( "\n", array_map( 'amuma_image_block', $rest ) ) . "</figure>\n<!-- /wp:gallery -->";
	}

	$postarr = array(
		'post_title'   => $title,
		'post_content' => implode( "\n\n", $blocks ),
		'post_status'  => $status,
		'post_type'    => 'post',
	);
	if ( $date && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && current_time( 'Y-m-d' ) !== $date ) {
		$postarr['post_date']     = $date . ' ' . current_time( 'H:i:s' );
		$postarr['post_date_gmt'] = get_gmt_from_date( $postarr['post_date'] );
		if ( 'publish' === $status && strtotime( $date ) > current_time( 'timestamp' ) ) { // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
			$postarr['post_status'] = 'future'; // fecha futura → se publica sola ese día.
		}
	}

	$id = wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ), '', array( 'back_link' => true ) );
	}
	if ( $cover ) {
		set_post_thumbnail( $id, $cover );
	}
	// Las fotos quedan asociadas a la noticia (útil en la biblioteca de medios).
	foreach ( $photos as $pid ) {
		if ( ! wp_get_post_parent_id( $pid ) ) {
			wp_update_post( array( 'ID' => $pid, 'post_parent' => $id ) );
		}
	}

	wp_safe_redirect( add_query_arg( 'hecho', $id, amuma_quick_post_url() ) );
	exit;
}
add_action( 'admin_post_amuma_quick_post', 'amuma_quick_post_save' );

/**
 * Editor normal: cada entrada nueva empieza con un párrafo y una galería listos para usar.
 */
add_filter(
	'register_post_type_args',
	function ( $args, $type ) {
		if ( 'post' === $type ) {
			$args['template'] = array(
				array( 'core/paragraph', array( 'placeholder' => 'Escribe aquí el texto de la noticia…' ) ),
				array( 'core/gallery', array( 'linkTo' => 'none' ) ),
			);
		}
		return $args;
	},
	10,
	2
);
