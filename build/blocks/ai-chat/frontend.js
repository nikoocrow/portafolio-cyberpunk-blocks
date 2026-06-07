/**
 * NikoCrow AI Chat — frontend.js  v1.1
 * ─────────────────────────────────────────────────────────────────
 * Three.js particle sphere avatar + cyberpunk chat UI.
 *
 * STATE MACHINE
 *   idle     — slow breathing pulse, cyan dominant, rings drift
 *   thinking — fast oscillation, purple/magenta, rings spin
 *   talking  — radial burst driven by real Web Audio analyser amplitude
 *
 * CHAT + BACKEND
 *   • Sends message to WordPress AJAX (action: nkb_ai_chat)
 *   • Passes session_id (UUID from sessionStorage) → PHP stores history
 *     in a transient so conversation context is maintained per-session
 *   • On AI response: calls TTS (action: nkb_ai_tts) if enabled
 *   • Decodes base64 MP3 → Blob → <audio> → Web Audio analyser
 *     so particles react to the actual ElevenLabs waveform
 *
 * PUBLIC API  (window.nkAiChat)
 *   .setState('idle'|'thinking'|'talking')
 *   .receiveMessage(text)     — inject AI reply from external code
 *   .connectAudio(audioEl)   — pipe any <audio> into the analyser
 *   .setAmplitude(0-1)       — manual amplitude override
 *
 * CONFIG  (injected by render.php via wp_localize_script)
 *   window.nkAiChatConfig = { ajaxUrl, nonce, ttsEnabled }
 * ─────────────────────────────────────────────────────────────────
 */
( function () {
	'use strict';

	/* ── Constants ──────────────────────────────────────────────── */
	var N     = 4096;
	var RINGS = 3;
	var S     = { IDLE: 'idle', THINKING: 'thinking', TALKING: 'talking' };

	/* Mock fallback — shown when Claude key is not yet configured */
	var MOCK = [
		"I've been building WordPress sites for 8+ years — custom themes, Gutenberg blocks, ACF integrations, you name it.",
		"On the Laravel side I work with Backpack CRUD, Sanctum auth, REST APIs and Salesforce integrations.",
		"I've worked with clients like Holafly, Re-Bath, Hometown America, and Upstream Rehabilitation.",
		"I also build AI agents and generative workflows — ComfyUI, Claude Code, n8n automations.",
		"My strongest stack: PHP, WordPress, Laravel, JavaScript, SCSS, Three.js, and REST APIs.",
	];
	var mockIdx = 0;

	/* ── Three.js state ─────────────────────────────────────────── */
	var renderer, scene, camera, clock;
	var particleGeo, particleMat, particleMesh;
	var positions, originalPos, colors, phases;
	var rings    = [];
	var waveBars = [];
	var root;

	var currentState  = S.IDLE;
	var stateTime     = 0;
	var talkAmplitude = 0;
	var targetAmp     = 0;
	var externalAmp   = 0;
	var mouseX = 0, mouseY = 0;
	var time   = 0;

	/* ── Colors ─────────────────────────────────────────────────── */
	function mc( hex ) { return new THREE.Color( hex ); }
	var C = { cyan: mc(0x00ffe7), magenta: mc(0xff00aa), white: mc(0xffffff), purple: mc(0x7700ff), blue: mc(0x0055ff) };

	function idleColor( t )          { return t < 0.6 ? C.cyan.clone().lerp(C.white, t*0.3) : t < 0.85 ? C.magenta.clone().lerp(C.cyan, (t-0.6)*2) : C.purple.clone().lerp(C.magenta, (t-0.85)*4); }
	function thinkingColor( t )      { return t < 0.5 ? C.purple.clone().lerp(C.blue, t*2)  : C.magenta.clone().lerp(C.purple, (t-0.5)*2); }
	function talkingColor( t, amp )  { return t < 0.5 ? C.cyan.clone().lerp(C.white, amp*0.9) : C.magenta.clone().lerp(C.cyan, t); }

	/* ── Session ID (conversation history key) ──────────────────── */
	var sessionId = ( function () {
		var key = 'nkb_chat_sid';
		var existing = sessionStorage.getItem( key );
		if ( existing ) return existing;
		var id = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace( /[xy]/g, function ( c ) {
			var r = Math.random() * 16 | 0;
			return ( c === 'x' ? r : ( r & 0x3 | 0x8 ) ).toString( 16 );
		} );
		sessionStorage.setItem( key, id );
		return id;
	}() );

	/* ═════════════════════════════════════════════════════════════
	   DOM BOOTSTRAP
	   ═════════════════════════════════════════════════════════════ */

	function bootstrap() {
		root = document.getElementById( 'nkb-ai-chat-root' );
		if ( ! root ) return;

		root.innerHTML =
			'<canvas id="nkb-ai-canvas"></canvas>' +
			'<div id="nkb-scanlines"></div>' +
			'<div id="nkb-vignette"></div>' +
			'<div id="nkb-hud">' +
				'<div class="nkb-corner nkb-tl"></div>' +
				'<div class="nkb-corner nkb-tr"></div>' +
				'<div class="nkb-corner nkb-bl"></div>' +
				'<div class="nkb-corner nkb-br"></div>' +
				'<div id="nkb-status-bar">NIKOCROW // LUNA_AI_v2.7 // ONLINE</div>' +
				'<div id="nkb-stats">SYS: NOMINAL<br>PARTICLES: ' + N + '<br>NET: CONNECTED<br>LAT: --ms</div>' +
				'<div id="nkb-state-label" data-state="idle">IDLE</div>' +
				'<div id="nkb-agent-name"><h2>LUNA</h2><p>AI ASSISTANT · NIKOCROW PORTFOLIO</p></div>' +
				'<div id="nkb-waveform"></div>' +
				'<div id="nkb-chat-panel">' +
					'<div id="nkb-chat-messages">' +
						'<div class="nkb-msg nkb-agent">' +
							'<span class="nkb-msg-tag">LUNA</span>' +
							'<span class="nkb-msg-text">Hi, I\'m Luna — Nico\'s AI assistant. Ask me anything about his experience, skills, or projects.</span>' +
						'</div>' +
					'</div>' +
					'<div id="nkb-chat-input-row">' +
						'<input id="nkb-chat-input" type="text" placeholder="type your question..." autocomplete="off"/>' +
						'<button id="nkb-send-btn">SEND ›</button>' +
					'</div>' +
					'<div id="nkb-chat-hint">ENTER to send &nbsp;·&nbsp; powered by claude ai</div>' +
				'</div>' +
			'</div>';

		initThree();
		buildWaveform();
		bindEvents();
		animate();
		refreshNonce();
	}

	/* Fetch a fresh nonce via admin-ajax.php (never cached by Varnish)
	 * to replace any stale nonce frozen inside a cached page. */
	function refreshNonce() {
		var cfg = window.nkAiChatConfig;
		if ( !cfg || !cfg.ajaxUrl ) return;
		var fd = new FormData();
		fd.append( 'action', 'nkb_get_nonce' );
		fetch( cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
			.then( function(r){ return r.json(); } )
			.then( function(data){ if ( data && data.success && data.data.nonce ) cfg.nonce = data.data.nonce; } )
			.catch( function(){} );
	}

	/* ═════════════════════════════════════════════════════════════
	   THREE.JS
	   ═════════════════════════════════════════════════════════════ */

	function initThree() {
		var canvas = root.querySelector( '#nkb-ai-canvas' );
		renderer = new THREE.WebGLRenderer( { canvas: canvas, antialias: true, alpha: true } );
		renderer.setPixelRatio( Math.min( window.devicePixelRatio, 2 ) );
		renderer.setClearColor( 0x000000, 1 );
		scene  = new THREE.Scene();
		camera = new THREE.PerspectiveCamera( 60, root.clientWidth / root.clientHeight, 0.1, 1000 );
		camera.position.z = 5;
		clock  = new THREE.Clock();
		doResize();
		window.addEventListener( 'resize', doResize );
		buildParticles();
		buildRings();
	}

	function doResize() {
		var w = root.clientWidth, h = root.clientHeight;
		renderer.setSize( w, h );
		camera.aspect = w / h;
		camera.updateProjectionMatrix();
	}

	function buildParticles() {
		positions   = new Float32Array( N * 3 );
		colors      = new Float32Array( N * 3 );
		originalPos = new Float32Array( N * 3 );
		phases      = new Float32Array( N );

		for ( var i = 0; i < N; i++ ) {
			var phi = Math.acos( 2 * Math.random() - 1 );
			var theta = 2 * Math.PI * Math.random();
			var r = 1.5 + ( Math.random() - 0.5 ) * 0.38;
			var x = r * Math.sin(phi) * Math.cos(theta);
			var y = r * Math.sin(phi) * Math.sin(theta);
			var z = r * Math.cos(phi);
			positions[i*3]=x; positions[i*3+1]=y; positions[i*3+2]=z;
			originalPos[i*3]=x; originalPos[i*3+1]=y; originalPos[i*3+2]=z;
			phases[i] = Math.random() * Math.PI * 2;
			var c = idleColor( Math.random() );
			colors[i*3]=c.r; colors[i*3+1]=c.g; colors[i*3+2]=c.b;
		}

		particleGeo = new THREE.BufferGeometry();
		particleGeo.setAttribute( 'position', new THREE.BufferAttribute( positions, 3 ) );
		particleGeo.setAttribute( 'color',    new THREE.BufferAttribute( colors,    3 ) );
		particleMat = new THREE.PointsMaterial( {
			size: 0.025, vertexColors: true, transparent: true, opacity: 0.9,
			sizeAttenuation: true, blending: THREE.AdditiveBlending, depthWrite: false,
		} );
		particleMesh = new THREE.Points( particleGeo, particleMat );
		scene.add( particleMesh );
	}

	function buildRings() {
		var radii   = [1.9, 2.2, 2.5];
		var rColors = [C.cyan, C.magenta, C.purple];
		for ( var ring = 0; ring < RINGS; ring++ ) {
			var geo = new THREE.BufferGeometry();
			var rPos = new Float32Array(256*3), rCol = new Float32Array(256*3);
			for ( var i = 0; i < 256; i++ ) {
				var a = (i/256) * Math.PI * 2;
				rPos[i*3]   = Math.cos(a)*radii[ring];
				rPos[i*3+1] = Math.sin(a)*radii[ring];
				rPos[i*3+2] = 0;
				rCol[i*3]=rColors[ring].r; rCol[i*3+1]=rColors[ring].g; rCol[i*3+2]=rColors[ring].b;
			}
			geo.setAttribute( 'position', new THREE.BufferAttribute(rPos,3) );
			geo.setAttribute( 'color',    new THREE.BufferAttribute(rCol,3) );
			var mat  = new THREE.LineBasicMaterial( { vertexColors:true, transparent:true, opacity:0.14, blending:THREE.AdditiveBlending } );
			var line = new THREE.LineLoop( geo, mat );
			line.rotation.x = (ring * Math.PI) / 5;
			scene.add( line );
			rings.push( { line: line, mat: mat } );
		}
	}

	function buildWaveform() {
		var el = root.querySelector( '#nkb-waveform' );
		for ( var i = 0; i < 32; i++ ) {
			var bar = document.createElement('div');
			bar.className = 'nkb-wave-bar';
			bar.style.animationDelay = (i/32*0.8)+'s';
			el.appendChild(bar);
			waveBars.push(bar);
		}
	}

	/* ═════════════════════════════════════════════════════════════
	   STATE MACHINE
	   ═════════════════════════════════════════════════════════════ */

	function setState( s ) {
		currentState = s; stateTime = 0;
		var label = root.querySelector('#nkb-state-label');
		if ( label ) { label.textContent = s.toUpperCase(); label.dataset.state = s; }
		switch ( s ) {
			case S.TALKING:  targetAmp = 1; particleMat.size = 0.028; break;
			case S.THINKING: targetAmp = 0; particleMat.size = 0.022; break;
			default:         targetAmp = 0; particleMat.size = 0.025;
		}
	}

	/* ═════════════════════════════════════════════════════════════
	   ANIMATION LOOP
	   ═════════════════════════════════════════════════════════════ */

	function animate() {
		requestAnimationFrame(animate);
		var delta = clock.getDelta();
		time += delta; stateTime += delta;

		var liveAmp  = getAudioAmplitude();
		var totalAmp = Math.max( targetAmp, liveAmp, externalAmp );
		talkAmplitude += ( totalAmp - talkAmplitude ) * 0.08;

		particleMesh.rotation.y += 0.002 + (currentState === S.THINKING ? 0.011 : 0);
		particleMesh.rotation.x += 0.0005;

		rings.forEach( function(r, i) {
			switch (currentState) {
				case S.THINKING:
					r.line.rotation.z += 0.006*(i+1);
					r.mat.opacity = 0.24 + Math.sin(time*2+i)*0.11;
					break;
				case S.TALKING:
					r.line.rotation.y += (0.003 + talkAmplitude*0.018)*(i+1);
					r.mat.opacity = 0.14 + Math.abs(Math.sin(time*3+i))*(0.28+talkAmplitude*0.38);
					break;
				default:
					r.line.rotation.x += 0.001;
					r.mat.opacity = 0.08 + Math.sin(time*0.5+i)*0.04;
			}
		} );

		camera.position.x += (mouseX*0.5 - camera.position.x)*0.022;
		camera.position.y += (mouseY*0.3 - camera.position.y)*0.022;
		camera.lookAt(scene.position);

		updateParticles();
		updateWaveform();
		renderer.render(scene, camera);
	}

	function updateParticles() {
		var pos = particleGeo.attributes.position.array;
		var col = particleGeo.attributes.color.array;
		var amp = talkAmplitude;

		for ( var i = 0; i < N; i++ ) {
			var ph = phases[i];
			var ox = originalPos[i*3], oy = originalPos[i*3+1], oz = originalPos[i*3+2];
			var len = Math.sqrt(ox*ox+oy*oy+oz*oz);
			var nx=ox/len, ny=oy/len, nz=oz/len;
			var disp=0, c, tf=i/N;

			switch (currentState) {
				case S.IDLE:
					disp = Math.sin(time*0.85+ph)*0.04;
					c = idleColor(tf);
					break;
				case S.THINKING:
					disp = Math.sin(time*2.6+ph)*0.14 + Math.cos(time*1.85+ph*1.5)*0.07;
					c = thinkingColor(tf);
					break;
				case S.TALKING:
					disp = Math.sin(time*8+ph)*(0.18+amp*0.26)
					     + Math.sin(time*5+ph*1.7)*(0.08+amp*0.12)
					     + Math.sin(time+ph)*0.025;
					c = talkingColor(tf, amp);
					break;
			}
			pos[i*3]=ox+nx*disp; pos[i*3+1]=oy+ny*disp; pos[i*3+2]=oz+nz*disp;
			col[i*3]=c.r; col[i*3+1]=c.g; col[i*3+2]=c.b;
		}
		particleGeo.attributes.position.needsUpdate = true;
		particleGeo.attributes.color.needsUpdate    = true;
	}

	function updateWaveform() {
		waveBars.forEach( function(b, i) {
			var h, op;
			if ( currentState === S.TALKING ) {
				h  = 4 + Math.abs(Math.sin(time*8+i*0.42)) * (12+talkAmplitude*14);
				op = (i>4 && i<28) ? (0.6+talkAmplitude*0.4) : 0.15;
			} else if ( currentState === S.THINKING ) {
				h  = 4 + Math.abs(Math.sin(time*3+i*0.5)) * 8;
				op = (i>12 && i<20) ? 0.7 : 0.12;
			} else {
				h  = 4 + Math.abs(Math.sin(time*0.6+i*0.28)) * 3.5;
				op = 0.18;
			}
			b.style.height  = h+'px';
			b.style.opacity = op;
		} );
	}

	/* ═════════════════════════════════════════════════════════════
	   WEB AUDIO API
	   ═════════════════════════════════════════════════════════════ */

	var audioCtx, analyser, audioDataArray;
	var micStream = null, ttsSource = null;
	var ttsAudio  = null;  // current <audio> element for TTS

	function getAudioAmplitude() {
		if (!analyser) return 0;
		analyser.getByteFrequencyData(audioDataArray);
		var sum=0;
		for (var i=0;i<audioDataArray.length;i++) sum+=audioDataArray[i];
		return (sum/audioDataArray.length)/255;
	}

	function ensureAudioCtx() {
		if (audioCtx) return;
		var Ctor = window.AudioContext || window.webkitAudioContext;
		if (!Ctor) return;
		audioCtx = new Ctor();
	}

	/**
	 * iOS / Android fix — must be called synchronously inside a user gesture.
	 * 1. Creates + resumes AudioContext (it starts suspended on mobile).
	 * 2. Plays a silent 1-frame buffer to unlock the Web Audio graph.
	 * 3. Creates and pre-unlocks an <audio> element so .play() works
	 *    later from an async callback (.then / fetch).
	 * Returns the pre-unlocked <audio> element (or null if not needed).
	 */
	function primeAudioForMobile() {
		/* Unlock Web Audio graph — must run inside a user gesture */
		ensureAudioCtx();
		if (audioCtx) {
			audioCtx.resume();
			try {
				/* Silent 1-sample buffer wakes up the audio graph on iOS */
				var buf = audioCtx.createBuffer(1, 1, 22050);
				var src = audioCtx.createBufferSource();
				src.buffer = buf;
				src.connect(audioCtx.destination);
				src.start(0);
			} catch(e) {}
		}

		/*
		 * Return a fresh <audio> element WITHOUT calling .play() here.
		 * Calling .play() with no src triggers an AbortError on iOS that
		 * permanently marks the element as failed, so TTS .play() later
		 * also fails. The AudioContext unlock above is sufficient to allow
		 * playback from an async context once the src is set.
		 */
		return new Audio();
	}

	function attachAnalyser( sourceNode ) {
		if (analyser) { try { analyser.disconnect(); } catch(e){} }
		analyser = audioCtx.createAnalyser();
		analyser.fftSize = 256;
		analyser.smoothingTimeConstant = 0.82;
		audioDataArray = new Uint8Array(analyser.frequencyBinCount);
		sourceNode.connect(analyser);
	}

	function setupMic(stream) {
		ensureAudioCtx(); if (!audioCtx) return;
		// disconnect TTS source if active
		if (ttsSource) { try { ttsSource.disconnect(); } catch(e){} ttsSource=null; }
		var src = audioCtx.createMediaStreamSource(stream);
		attachAnalyser(src);
		micStream = stream;
	}

	function stopMic() {
		if (micStream) { micStream.getTracks().forEach(function(t){ t.stop(); }); micStream=null; }
		if (analyser)  { try { analyser.disconnect(); } catch(e){} analyser=null; }
	}

	/**
	 * Connect a <audio> element to the Web Audio analyser.
	 * Particles will react to the audio output in real time.
	 * Audio still plays through speakers (connected to destination).
	 * @param {HTMLMediaElement} audioEl
	 */
	function connectAudioElement(audioEl) {
		ensureAudioCtx(); if (!audioCtx) return;
		stopMic();
		if (ttsSource) { try { ttsSource.disconnect(); } catch(e){} }
		ttsSource = audioCtx.createMediaElementSource(audioEl);
		attachAnalyser(ttsSource);
		ttsSource.connect(audioCtx.destination); // keep audible
	}

	/* ═════════════════════════════════════════════════════════════
	   ElevenLabs TTS
	   ═════════════════════════════════════════════════════════════ */

	/**
	 * Request TTS audio from the WordPress AJAX handler.
	 * If ElevenLabs is configured, plays real voice audio.
	 * Particles react to the actual audio waveform via Web Audio API.
	 * Falls back to simulated amplitude if TTS is not available.
	 *
	 * @param {string}   text     Text to synthesize
	 * @param {Function} onEnded  Called when audio finishes (or on error)
	 */
	/**
	 * @param {string}            text           Text to synthesize
	 * @param {Function|null}     onEnded        Called when playback ends
	 * @param {HTMLAudioElement}  primedAudio    Pre-unlocked <audio> from primeAudioForMobile()
	 */
	function playTTS( text, onEnded, primedAudio ) {
		var cfg = window.nkAiChatConfig;
		if ( !cfg || !cfg.ajaxUrl || !cfg.ttsEnabled ) {
			simulateTalking( text, onEnded );
			return;
		}

		var fd = new FormData();
		fd.append('action', 'nkb_ai_tts');
		fd.append('nonce',  cfg.nonce || '');
		fd.append('text',   text.substring(0, 500));

		fetch(cfg.ajaxUrl, { method:'POST', body:fd })
			.then(function(r){ return r.json(); })
			.then(function(data){
				if (!data.success || !data.data || !data.data.audio) {
					simulateTalking(text, onEnded);
					return;
				}

				/* Decode base64 MP3 → Blob → object URL */
				var b64    = data.data.audio;
				var mime   = data.data.mime || 'audio/mpeg';
				var binary = atob(b64);
				var bytes  = new Uint8Array(binary.length);
				for (var i=0; i<binary.length; i++) bytes[i]=binary.charCodeAt(i);
				var blob = new Blob([bytes], { type: mime });
				var url  = URL.createObjectURL(blob);

				/*
				 * iOS fix: reuse the pre-unlocked element created during the
				 * user gesture. Setting .src on an already-unlocked element
				 * lets .play() succeed from async context.
				 */
				ttsAudio = primedAudio || new Audio();
				ttsAudio.src = url;

				/*
				 * Connect to Web Audio for particle reactivity.
				 * Wrapped in try/catch — createMediaElementSource can throw on
				 * some iOS versions; audio still plays if it fails.
				 */
				try {
					connectAudioElement(ttsAudio);
				} catch(e) {
					/* Web Audio routing failed — audio plays without particle sync */
				}

				/* Make sure AudioContext is running */
				if (audioCtx && audioCtx.state === 'suspended') {
					audioCtx.resume();
				}

				function cleanup() {
					URL.revokeObjectURL(url);
					ttsAudio = null;
					setState(S.IDLE);
					if (onEnded) onEnded();
				}
				ttsAudio.addEventListener('ended', cleanup);
				ttsAudio.addEventListener('error', cleanup);

				setState(S.TALKING);
				ttsAudio.play().catch(function() {
					/* Still blocked — fall back to animation-only */
					cleanup();
					simulateTalking(text, onEnded);
				});
			})
			.catch(function() {
				simulateTalking(text, onEnded);
			});
	}

	/**
	 * Simulate talking state for a duration based on text length.
	 * Used when ElevenLabs is not configured or audio fails.
	 */
	function simulateTalking(text, onEnded) {
		setState(S.TALKING);
		var duration = Math.min(text.length * 55, 6000);
		setTimeout(function() {
			setState(S.IDLE);
			if (onEnded) onEnded();
		}, duration);
	}

	/* ═════════════════════════════════════════════════════════════
	   CHAT UI
	   ═════════════════════════════════════════════════════════════ */

	function addMessage(role, text) {
		var msgs = root.querySelector('#nkb-chat-messages');
		var div  = document.createElement('div');
		div.className = 'nkb-msg nkb-'+role;
		var tag = document.createElement('span'); tag.className='nkb-msg-tag'; tag.textContent=role==='user'?'YOU':'LUNA';
		var txt = document.createElement('span'); txt.className='nkb-msg-text'; txt.textContent=text;
		div.appendChild(tag); div.appendChild(txt);
		msgs.appendChild(div);
		msgs.scrollTop = msgs.scrollHeight;
	}

	function addTyping() {
		var msgs = root.querySelector('#nkb-chat-messages');
		var div  = document.createElement('div');
		div.className='nkb-msg nkb-agent'; div.id='nkb-typing';
		div.innerHTML='<span class="nkb-msg-tag">LUNA</span><span class="nkb-msg-text nkb-typing-dots"><span>.</span><span>.</span><span>.</span></span>';
		msgs.appendChild(div); msgs.scrollTop=msgs.scrollHeight;
	}

	function removeTyping() {
		var el=root.querySelector('#nkb-typing'); if(el) el.remove();
	}

	/* ── Send message ─────────────────────────────────────────── */
	function sendMessage() {
		var input = root.querySelector('#nkb-chat-input');
		var text  = input.value.trim();
		if (!text) return;
		input.value = '';

		addMessage('user', text);
		setState(S.THINKING);
		addTyping();

		/*
		 * iOS / Android autoplay fix:
		 * primeAudioForMobile() MUST run here, synchronously inside the
		 * user-gesture handler, BEFORE any async operation (fetch).
		 * It resumes AudioContext and pre-unlocks an <audio> element so
		 * .play() succeeds later from inside the fetch .then() callback.
		 */
		var cfg = window.nkAiChatConfig;
		var primedAudio = (cfg && cfg.ttsEnabled) ? primeAudioForMobile() : null;

		/* ── WordPress AJAX ──────────────────────────────────── */
		if ( cfg && cfg.ajaxUrl ) {
			var fd = new FormData();
			fd.append('action',     'nkb_ai_chat');
			fd.append('nonce',      cfg.nonce    || '');
			fd.append('message',    text);
			fd.append('session_id', sessionId);

			fetch(cfg.ajaxUrl, { method:'POST', body:fd })
				.then(function(r){ return r.json(); })
				.then(function(data){
					removeTyping();
					if (!data.success) {
						var errMsg = (data.data && data.data.message) ? data.data.message : 'Something went wrong. Try again.';
						addMessage('agent', errMsg);
						setState(S.IDLE);
						return;
					}
					var reply = data.data.message;
					var tts   = !! data.data.tts_enabled;

					/* Update config ttsEnabled dynamically */
					if (cfg) cfg.ttsEnabled = tts;

					addMessage('agent', reply);
					playTTS(reply, null, primedAudio);
				})
				.catch(function(){
					removeTyping();
					addMessage('agent', 'Connection error — please try again.');
					setState(S.IDLE);
				});
			return;
		}

		/* ── Mock fallback (no ajaxUrl) ──────────────────────── */
		setTimeout(function(){
			removeTyping();
			var reply = MOCK[mockIdx++ % MOCK.length];
			addMessage('agent', reply);
			simulateTalking(reply, null);
		}, 1200 + Math.random()*700);
	}

	/* ═════════════════════════════════════════════════════════════
	   EVENTS
	   ═════════════════════════════════════════════════════════════ */

	function bindEvents() {
		root.querySelector('#nkb-send-btn').addEventListener('click', sendMessage);
		root.querySelector('#nkb-chat-input').addEventListener('keydown', function(e){
			if (e.key==='Enter') sendMessage();
		});

		root.addEventListener('mousemove', function(e){
			var rect=root.getBoundingClientRect();
			mouseX=((e.clientX-rect.left)/rect.width-0.5)*2;
			mouseY=((e.clientY-rect.top)/rect.height-0.5)*-2;
		});
		root.addEventListener('mouseleave', function(){ mouseX=0; mouseY=0; });
	}

	/* ═════════════════════════════════════════════════════════════
	   PUBLIC API  —  window.nkAiChat
	   ═════════════════════════════════════════════════════════════ */

	window.nkAiChat = {
		setState:       function(s)   { if(root) setState(s); },
		receiveMessage: function(txt) {
			if (!root) return;
			removeTyping();
			addMessage('agent', txt);
			playTTS(txt, null);
		},
		connectAudio:  connectAudioElement,
		setAmplitude:  function(amp) { externalAmp=Math.max(0,Math.min(1,amp)); },
		STATE:         S,
	};

	/* ═════════════════════════════════════════════════════════════
	   BOOT
	   ═════════════════════════════════════════════════════════════ */

	function waitForThree() {
		if (typeof THREE === 'undefined') { setTimeout(waitForThree, 40); return; }
		if (document.readyState==='loading') {
			document.addEventListener('DOMContentLoaded', bootstrap);
		} else { bootstrap(); }
	}
	waitForThree();

}() );
