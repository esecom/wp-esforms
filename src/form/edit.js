import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	ComboboxControl,
	ExternalLink,
	Notice,
	PanelBody,
	Placeholder,
	RadioControl,
	Spinner,
	TextControl,
} from '@wordpress/components';

const config = window.esecomEsforms || {};
const SLUG = /^[a-z0-9-]{3,40}$/;

const statusLabel = ( status ) => {
	if ( status === 'paused' ) {
		return __( 'paused', 'esecom-esforms' );
	}
	if ( status === 'draft' ) {
		return __( 'not published', 'esecom-esforms' );
	}
	return '';
};

/** Load the list of forms through the REST route of the plugin. */
function useForms() {
	const [ state, setState ] = useState( {
		loading: !! config.connected,
		connected: !! config.connected,
		forms: [],
		error: '',
	} );

	const load = ( refresh = false ) => {
		if ( ! config.connected ) {
			return;
		}
		setState( ( s ) => ( { ...s, loading: true } ) );
		apiFetch( {
			path: `/esecom-esforms/v1/forms${ refresh ? '?refresh=1' : '' }`,
		} )
			.then( ( data ) =>
				setState( {
					loading: false,
					connected: !! data.connected,
					forms: data.forms || [],
					error: data.error || '',
				} )
			)
			.catch( ( e ) =>
				setState( ( s ) => ( {
					...s,
					loading: false,
					error: e?.message || '',
				} ) )
			);
	};

	useEffect( () => load(), [] );

	return { ...state, reload: () => load( true ) };
}

/**
 * Preview of the real form in a frame; height comes from the form (like embed.js).
 *
 * @param {Object} props      Props.
 * @param {string} props.slug Slug of the form.
 */
function Preview( { slug } ) {
	const ref = useRef();
	const [ height, setHeight ] = useState( 420 );
	const id = useRef( 'esfwp' + Math.random().toString( 36 ).slice( 2 ) );
	const origin = config.serviceUrl;

	useEffect( () => {
		const win = ref.current?.ownerDocument?.defaultView;
		if ( ! win ) {
			return;
		}
		const onMessage = ( event ) => {
			const data = event.data;
			if (
				event.origin !== origin ||
				! data ||
				data.esforms !== 1 ||
				data.id !== id.current ||
				event.source !== ref.current?.contentWindow
			) {
				return;
			}
			if ( data.type === 'height' && data.height > 0 ) {
				setHeight( Math.ceil( data.height ) );
			}
		};
		win.addEventListener( 'message', onMessage );
		return () => win.removeEventListener( 'message', onMessage );
	}, [ slug, origin ] );

	const hash = new URLSearchParams( {
		id: id.current,
		src: window.location.href,
	} ).toString();

	return (
		<div className="esecom-esforms-preview">
			<iframe
				ref={ ref }
				title={ __( 'Preview of the form', 'esecom-esforms' ) }
				src={ `${ origin }/f/${ slug }?embed=1#${ hash }` }
				style={ { height: `${ height }px` } }
				scrolling="no"
				tabIndex="-1"
			/>
			{ /* Covers the frame so that clicking selects the block instead of filling in the form. */ }
			<div className="esecom-esforms-preview__shield" />
		</div>
	);
}

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { slug, mode, title } = attributes;
	const blockProps = useBlockProps();
	const { loading, connected, forms, error, reload } = useForms();
	const [ manual, setManual ] = useState( ! config.connected );

	const current = forms.find( ( f ) => f.slug === slug );
	const options = forms.map( ( f ) => ( {
		value: f.slug,
		label: statusLabel( f.status )
			? `${ f.title } (${ statusLabel( f.status ) })`
			: f.title,
	} ) );

	const choose = ( value ) => {
		const form = forms.find( ( f ) => f.slug === value );
		setAttributes( { slug: value || '', title: form ? form.title : '' } );
	};

	const picker = (
		<div className="esecom-esforms-picker">
			{ connected && ! manual && (
				<>
					<ComboboxControl
						__nextHasNoMarginBottom
						label={ __( 'Form', 'esecom-esforms' ) }
						value={ slug }
						options={ options }
						onChange={ choose }
						help={
							loading
								? __( 'Loading forms …', 'esecom-esforms' )
								: sprintf(
										/* translators: %s: name of the esForms customer */
										__( 'Forms of %s', 'esecom-esforms' ),
										config.tenant
								  )
						}
					/>
					<Button
						variant="link"
						onClick={ reload }
						disabled={ loading }
					>
						{ __( 'Reload list', 'esecom-esforms' ) }
					</Button>
				</>
			) }
			{ ( ! connected || manual ) && (
				<TextControl
					__nextHasNoMarginBottom
					label={ __( 'Form slug', 'esecom-esforms' ) }
					value={ slug }
					onChange={ ( value ) =>
						setAttributes( {
							slug: value.trim().toLowerCase(),
							title: '',
						} )
					}
					help={ __(
						'The slug is the last part of the form address, e.g. forms.esecom.de/f/abcd1234.',
						'esecom-esforms'
					) }
				/>
			) }
			{ connected && (
				<Button variant="link" onClick={ () => setManual( ! manual ) }>
					{ manual
						? __( 'Choose from list', 'esecom-esforms' )
						: __( 'Enter slug manually', 'esecom-esforms' ) }
				</Button>
			) }
		</div>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Choose form', 'esecom-esforms' ) }>
					{ picker }
				</PanelBody>
				<PanelBody title={ __( 'Display', 'esecom-esforms' ) }>
					<RadioControl
						selected={ mode }
						options={ [
							{
								value: 'frame',
								label: __( 'In a frame', 'esecom-esforms' ),
							},
							{
								value: 'inline',
								label: __(
									'Adapt to the website',
									'esecom-esforms'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { mode: value } )
						}
						help={
							mode === 'inline'
								? __(
										'Without a frame: the design from esForms is the default, your theme can change colours and fonts with CSS.',
										'esecom-esforms'
								  )
								: __(
										'The form looks exactly as designed in esForms and adjusts its height. Your theme cannot change it.',
										'esecom-esforms'
								  )
						}
					/>
				</PanelBody>
				{ current && (
					<PanelBody title={ __( 'In esForms', 'esecom-esforms' ) }>
						<p>
							<ExternalLink href={ current.edit_url }>
								{ __( 'Edit form', 'esecom-esforms' ) }
							</ExternalLink>
						</p>
						<p>
							<ExternalLink href={ current.answers_url }>
								{ __( 'View answers', 'esecom-esforms' ) }
							</ExternalLink>
						</p>
					</PanelBody>
				) }
			</InspectorControls>

			<div { ...blockProps }>
				{ error && (
					<Notice status="warning" isDismissible={ false }>
						{ error }
					</Notice>
				) }
				{ current && current.status !== 'live' && (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'This form is not published. Visitors see a notice from esForms instead.',
							'esecom-esforms'
						) }
					</Notice>
				) }
				{ SLUG.test( slug ) ? (
					<Preview slug={ slug } key={ slug } />
				) : (
					<Placeholder
						icon="feedback"
						label={ __( 'esForms Form', 'esecom-esforms' ) }
						instructions={
							connected
								? __( 'Choose a form.', 'esecom-esforms' )
								: __(
										'Enter the slug of a form or connect this website with esForms to choose from a list.',
										'esecom-esforms'
								  )
						}
					>
						{ loading ? <Spinner /> : picker }
						{ ! connected && config.settingsUrl && (
							<p>
								<a href={ config.settingsUrl }>
									{ __(
										'Connect with esForms',
										'esecom-esforms'
									) }
								</a>
							</p>
						) }
					</Placeholder>
				) }
				{ isSelected && title && (
					<p className="esecom-esforms-caption">{ title }</p>
				) }
			</div>
		</>
	);
}
