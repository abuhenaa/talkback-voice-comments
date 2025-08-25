/* global tvcwComments */
(function($) {
    'use strict';

    // Helper function to get product ID from multiple sources
    function getProductId() {
        let productId = $('input[name="comment_post_ID"]').val();
        let method = 'comment_post_ID';
        
        // Fallback methods if comment_post_ID is not available
        if (!productId) {
            // Method 1: Try to get from our custom product ID field
            productId = $('input[name="tvcw_product_id"]').val();
            method = 'tvcw_product_id';
        }
        
        if (!productId) {
            // Method 2: Try to get from WooCommerce product ID
            productId = $('button[name="add-to-cart"]').val();
            method = 'add-to-cart';
        }
        
        return productId;
    }

    // Voice recorder class
    class VoiceRecorder {
        constructor() {
            this.mediaRecorder = null;
            this.audioChunks = [];
            this.isRecording = false;
            this.timer = null;
            this.duration = 0;
            this.maxDuration = tvcwComments.maxVoiceDuration || 60; // Configurable from admin settings
            this.audioBlob = null;
            this.audioUrl = null;
            this.currentAudio = null;
            this.setupEventListeners();
        }

        setupEventListeners() {
            $('.voice-comment-button').on('click', () => this.toggleRecordingPanel());
            $('#start-recording').on('click', () => this.startRecording());
            $('#stop-recording').on('click', () => this.stopRecording());
            $('#play-recording').on('click', () => this.playRecording());
            
            $('#restart-recording').on('click', () => this.restartRecording());
            $('.review-form .form-submit .submit').on('click', () => this.submitVoiceComment());
        }

        toggleRecordingPanel() {
            const panel = $('.voice-recording-panel');
            if (panel.is(':visible')) {
                panel.hide();
            } else {
                panel.show();
                this.resetRecordingState();
            }
        }

        resetRecordingState() {
            this.isRecording = false;
            this.audioChunks = [];
            this.duration = 0;
            this.audioBlob = null;
            this.audioUrl = null;
            
            // Stop any currently playing audio
            if (this.currentAudio) {
                this.currentAudio.pause();
                this.currentAudio = null;
            }
            
            $('.recording-text').text('Ready to record');
            $('.recording-timer').text('');
            $('.progress-fill').css('width', '0%');
            $('.recording-indicator').removeClass('recording');
            
            $('#start-recording').show();
            $('#stop-recording').hide();
            $('#play-recording').hide().removeClass('playing');
            $('#restart-recording').hide();
            $('#submit-voice-comment').hide();
        }


        async startRecording() {
            console.log('startRecording');
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        sampleRate: 44100
                    } 
                });
                
                this.mediaRecorder = new MediaRecorder(stream, {
                    mimeType: 'audio/webm;codecs=opus'
                });
                
                this.audioChunks = [];

                this.mediaRecorder.ondataavailable = (event) => {
                    if (event.data.size > 0) {
                        this.audioChunks.push(event.data);
                    }
                };

                this.mediaRecorder.onstop = () => {
                    this.processRecording();
                    // Stop all tracks to release microphone
                    stream.getTracks().forEach(track => track.stop());
                };

                this.mediaRecorder.start(1000); // Collect data every second
                this.isRecording = true;
                this.startTimer();
                
                $('.recording-text').text('Recording...');
                $('.recording-indicator').addClass('recording');
                $('#start-recording').hide();
                $('#stop-recording').show();
                
                // Reset progress bar for new recording
                this.resetProgressBar();
                
            } catch (error) {
                console.error('Error accessing microphone:', error);
                alert('Error accessing microphone: ' + error.message);
            }
        }

        async stopRecording() {
            if (this.mediaRecorder && this.isRecording) {
                this.mediaRecorder.stop();
                this.isRecording = false;
                this.stopTimer();
                
                $('.recording-text').text('Processing recording...');
                $('.recording-indicator').removeClass('recording');
                $('#stop-recording').hide();
                
                // Reset progress bar animations
                this.resetProgressBar();
            }
        }
        
        resetProgressBar() {
            // Remove recording class to stop animations
            $('.recording-progress').removeClass('recording');
            
            // Reset pitch bars
            $('.pitch-bar').css({
                'height': '20%',
                'animation-delay': '0s'
            });
        }

        startTimer() {
            this.duration = 0;
            this.updateTimerDisplay();
            
            this.timer = setInterval(() => {
                this.duration++;
                this.updateTimerDisplay();
                this.updateProgressBar();
                
                if (this.duration >= this.maxDuration) {
                    this.stopRecording();
                }
            }, 1000);
        }

        stopTimer() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
        }

        updateTimerDisplay() {
            const remaining = this.maxDuration - this.duration;
            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;
            $('.recording-timer').text(
                `${minutes}:${seconds.toString().padStart(2, '0')} remaining`
            );
        }

        updateProgressBar() {
            const progress = (this.duration / this.maxDuration) * 100;
            $('.progress-fill').css('width', progress + '%');
            
            // Add recording class for enhanced animations
            $('.recording-progress').addClass('recording');
            
            // Simulate audio pitch visualization
            this.updatePitchVisualization();
        }
        
        updatePitchVisualization() {
            // Simulate audio pitch bars animation
            $('.pitch-bar').each((index, bar) => {
                const randomHeight = Math.random() * 80 + 20; // 20% to 100%
                const randomDelay = Math.random() * 0.5;
                
                $(bar).css({
                    'height': randomHeight + '%',
                    'animation-delay': randomDelay + 's'
                });
            });
        }

        async processRecording() {
            try {
                // Create audio blob
                this.audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                
                // Create object URL for playback
                if (this.audioUrl) {
                    URL.revokeObjectURL(this.audioUrl);
                }
                this.audioUrl = URL.createObjectURL(this.audioBlob);
                
                // Show playback controls
                $('.recording-text').text('Recording completed');
                $('#play-recording').show();
                $('#restart-recording').show();
                $('#submit-voice-comment').show();
                
            } catch (error) {
                console.error('Error processing recording:', error);
                alert('Error processing recording: ' + error.message);
            }
        }

        /**
         * STEP 1: Convert audio blob to MP3 using Lame.js for compression
         * 
         * This function performs client-side audio compression to reduce file size by 85-95%
         * Process: WebM Audio → AudioContext Decode → Resample → Mono → MP3 Encoding (Low Bitrate)
         * 
         * @param {Blob} audioBlob - The original audio blob (WebM format)
         * @returns {Promise<Blob>} - MP3 encoded blob (compressed format)
         */
        async convertToMp3(audioBlob) {
            return new Promise((resolve, reject) => {
                try {
                    // AudioContext provides methods for decoding and manipulating audio data
                    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                     
                    // FileReader converts the Blob to ArrayBuffer for audio processing
                    const fileReader = new FileReader();
                    
                    
                    fileReader.onload = async (e) => {
                        try {
                            // decodeAudioData converts the binary data into an AudioBuffer object
                            // AudioBuffer contains the raw audio samples and metadata
                            const audioBuffer = await audioContext.decodeAudioData(e.target.result);
                            
                            console.log('🎧 Audio decoded successfully');
                            console.log('📈 Sample rate:', audioBuffer.sampleRate, 'Hz');
                            console.log('⏱️ Duration:', audioBuffer.duration.toFixed(2), 'seconds');
                            console.log('🔊 Channels:', audioBuffer.numberOfChannels);
                            
                            // STEP 2B: Configure target sample rate for optimal voice compression
                            const targetSampleRate = 22050; // Optimal for voice (human speech range: 85-255Hz)
                            
                            // STEP 2C: Resample audio to 22050Hz for optimal voice compression
                            const resampledData = this.resampleAudio(audioBuffer, targetSampleRate);
                            console.log('📊 Resampled samples:', resampledData.length);
                            
                            // STEP 3: Configure MP3 encoder with aggressive compression settings for voice
                            // Parameters: channels(1), sampleRate(22050), bitrate(64kbps)
                            // - Mono (1 channel) for voice recordings
                            // - 22050Hz sample rate is optimal for voice (human speech range: 85-255Hz)
                            // - 64kbps provides excellent compression while maintaining voice clarity
                            const mp3Encoder = new lamejs.Mp3Encoder(1, targetSampleRate, 64);
                            const mp3Data = [];
                            
                            // STEP 4: Convert Float32 audio data to Int16 format
                            // Lame.js requires Int16 data, but Web Audio API provides Float32
                            // Float32 range: -1.0 to 1.0, Int16 range: -32768 to 32767
                            const sampleBlockSize = 1152; // Lame.js recommended block size for optimal encoding
                            const int16Data = new Int16Array(resampledData.length);
                            
                            console.log('🔄 Converting audio format...');
                            for (let i = 0; i < resampledData.length; i++) {
                                // Clamp the float value between -1 and 1
                                const s = Math.max(-1, Math.min(1, resampledData[i]));
                                // Convert to Int16: negative values use 0x8000, positive use 0x7FFF
                                int16Data[i] = s < 0 ? s * 0x8000 : s * 0x7FFF;
                            }
                            
                            // STEP 5: Encode audio data in chunks for memory efficiency
                            console.log('🎼 Encoding to MP3 with 64kbps...');
                            for (let i = 0; i < int16Data.length; i += sampleBlockSize) {
                                // Process audio in blocks of 1152 samples (Lame.js optimal size)
                                const sampleChunk = int16Data.subarray(i, i + sampleBlockSize);
                                
                                // Encode this chunk to MP3
                                const mp3buf = mp3Encoder.encodeBuffer(sampleChunk);
                                
                                // Add encoded data to our collection if it contains data
                                if (mp3buf.length > 0) {
                                    mp3Data.push(mp3buf);
                                }
                            }
                            
                            // STEP 6: Finalize the MP3 encoding
                            // flush() processes any remaining audio data and finalizes the MP3 file
                            const mp3buf = mp3Encoder.flush();
                            if (mp3buf.length > 0) {
                                mp3Data.push(mp3buf);
                            }
                            
                            // STEP 7: Create the final MP3 blob
                            // Combine all encoded chunks into a single MP3 file
                            const mp3Blob = new Blob(mp3Data, { type: 'audio/mp3' });
                            
                            // STEP 8: Log compression statistics
                            const originalSize = audioBlob.size;
                            const mp3Size = mp3Blob.size;
                            const compressionRatio = ((originalSize - mp3Size) / originalSize * 100);
                            
                            console.log('✅ MP3 conversion completed successfully!');
                            console.log('📊 Original size:', (originalSize / 1024).toFixed(2), 'KB');
                            console.log('📊 MP3 size:', (mp3Size / 1024).toFixed(2), 'KB');
                            console.log('📉 Compression ratio:', compressionRatio.toFixed(1) + '%');
                            console.log('🚀 File size reduced by:', (originalSize - mp3Size) / 1024, 'KB');
                            
                            // STEP 9: Resolve with the compressed MP3 blob
                            resolve(mp3Blob);
                            
                        } catch (error) {
                            console.error('❌ Error during MP3 conversion:', error);
                            reject(error);
                        }
                    };
                    
                    // Handle file reading errors
                    fileReader.onerror = (error) => {
                        console.error('❌ Error reading audio file:', error);
                        reject(error);
                    };
                    
                    // STEP 1C: Start reading the audio blob as ArrayBuffer
                    // This triggers the onload event when reading is complete
                    fileReader.readAsArrayBuffer(audioBlob);
                    
                } catch (error) {
                    console.error('❌ Error initializing MP3 conversion:', error);
                    reject(error);
                }
            });
        }

        /**
         * Resample audio to target sample rate for better compression
         * 
         * @param {AudioBuffer} audioBuffer - Original audio buffer
         * @param {number} targetSampleRate - Target sample rate (e.g., 22050 for voice)
         * @returns {Float32Array} - Resampled audio data
         */
        resampleAudio(audioBuffer, targetSampleRate) {
            const originalSampleRate = audioBuffer.sampleRate;
            const originalLength = audioBuffer.length;
            const targetLength = Math.round(originalLength * targetSampleRate / originalSampleRate);
            
            // Get mono audio data (average all channels if stereo)
            let monoData;
            if (audioBuffer.numberOfChannels === 1) {
                monoData = audioBuffer.getChannelData(0);
            } else {
                // Convert stereo to mono by averaging channels
                const leftChannel = audioBuffer.getChannelData(0);
                const rightChannel = audioBuffer.getChannelData(1);
                monoData = new Float32Array(originalLength);
                for (let i = 0; i < originalLength; i++) {
                    monoData[i] = (leftChannel[i] + rightChannel[i]) / 2;
                }
            }
            
            // Simple linear interpolation resampling
            const resampledData = new Float32Array(targetLength);
            for (let i = 0; i < targetLength; i++) {
                const originalIndex = (i * originalSampleRate) / targetSampleRate;
                const index1 = Math.floor(originalIndex);
                const index2 = Math.min(index1 + 1, originalLength - 1);
                const fraction = originalIndex - index1;
                
                if (index1 === index2) {
                    resampledData[i] = monoData[index1];
                } else {
                    resampledData[i] = monoData[index1] * (1 - fraction) + monoData[index2] * fraction;
                }
            }
            
            return resampledData;
        }

        playRecording() {
            if (this.audioUrl) {
                const button = $('#play-recording');
                const isPlaying = button.hasClass('playing');
                
                if (isPlaying) {
                    // Pause the audio
                    if (this.currentAudio) {
                        this.currentAudio.pause();
                        this.currentAudio = null;
                    }
                    button.removeClass('playing');
                    button.html('<span class="dashicons dashicons-controls-play"></span> Play Recording');
                } else {
                    // Play the audio
                    this.currentAudio = new Audio(this.audioUrl);
                    
                    this.currentAudio.onplay = () => {
                        button.addClass('playing');
                        button.html('<span class="dashicons dashicons-controls-pause"></span> Pause');
                    };
                    
                    this.currentAudio.onpause = () => {
                        button.removeClass('playing');
                        button.html('<span class="dashicons dashicons-controls-play"></span> Play Recording');
                    };
                    
                    this.currentAudio.onended = () => {
                        button.removeClass('playing');
                        button.html('<span class="dashicons dashicons-controls-play"></span> Play Recording');
                        this.currentAudio = null;
                    };
                    
                    this.currentAudio.play();
                }
            }
        }

        restartRecording() {
            this.resetRecordingState();
            this.startRecording();
        }

        /**
         * STEP 2: Submit voice comment with MP3 compression
         * 
         * This function handles the complete submission process including:
         * 1. Validation of form data
         * 2. MP3 conversion for compression (85-95% file size reduction)
         * 3. AJAX upload with progress feedback
         * 
         * Benefits: Faster uploads, bandwidth savings, better user experience
         */
        async submitVoiceComment() {
            // STEP 2A: Validate form inputs before processing
            const sentiment     = $('input[name="comment_sentiment"]:checked').val();
            const comment       = $('#comment').val();
            const external_link = $('input[name="external_link"]').val();
            
            if (!sentiment) {
                alert(libookinComments.i18n.selectSentiment);
                return;
            }

            if (!this.audioBlob) {
                alert('No recording to submit');
                return;
            }

            // STEP 2B: Prepare UI for the conversion process
            const submitButton = $('.review-form .form-submit .submit');
            const originalText = submitButton.attr('value');
            
            // Show conversion status to user and prevent double submission
            submitButton.attr('value', 'Converting audio...');
            submitButton.prop('disabled', true);

            try {

                const mp3Blob = await this.convertToMp3(this.audioBlob);
                
                submitButton.attr('value', 'Uploading...');
                
                // Get product ID using helper function
                const productId = getProductId();                
                
                // Prepare form data with compressed MP3
                const formData = new FormData();
                formData.append('action', 'save_voice_comment');
                formData.append('nonce', libookinComments.nonce);
                formData.append('product_id', productId);
                formData.append('comment_sentiment', sentiment);
                formData.append('comment_content', comment);
                formData.append('external_link', $('input[name="external_link"]').val());
                
                // Use compressed MP3 instead of original WebM
                formData.append('voice_comment', mp3Blob, 'voice-comment.mp3');
                
                // Send AJAX request with compressed audio
                const response = await $.ajax({
                    url: libookinComments.ajaxUrl,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                });

                // Handle server response
                if (response.success) {
                    alert('Voice comment submitted successfully!');
                    location.reload();
                } else {
                    alert(response.data);
                }
                
            } catch (error) {
                console.error('❌ Error during voice comment submission:', error);
                alert('Error submitting voice comment: ' + error.message);
            } finally {
                // Reset UI state regardless of success/failure
                submitButton.attr('value', originalText);
                submitButton.prop('disabled', false);
            }
        }
    }

    // Word count class
    class WordCount {
        constructor() {
            this.setupEventListeners();
        }

        setupEventListeners() {
            $('#comment').on('input', (e) => this.updateWordCount(e));
        }

        updateWordCount(event) {
            const textarea = $(event.target);
            const text = textarea.val();
            const words = text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
            const maxWords = libookinComments.maxWords;
            
            $('#word-count-display').text(words);
            
            if (words > maxWords) {
                $('#word-count-display').css('color', '#ff4444');
                // Truncate text to max words
                const truncatedText = text.trim().split(/\s+/).slice(0, maxWords).join(' ');
                textarea.val(truncatedText);
                alert(libookinComments.i18n.maxWords);
            } else if (words >= maxWords * 0.9) {
                $('#word-count-display').css('color', '#ff8800');
            } else {
                $('#word-count-display').css('color', '#666');
            }
        }
    }

    // Comment rating class
    class CommentRating {
        constructor() {
            this.setupEventListeners();
        }

        setupEventListeners() {
            $(document).on('click', '.comment-action-item.thumbs-up', (e) => this.rateComment(e));
            $(document).on('click', '.comment-action-item.report-comment', (e) => this.showReportDialog(e));
        }

        async rateComment(event) {
            const actionItem = $(event.currentTarget);
            const commentId = actionItem.data('comment-id');

            try {
                const response = await $.post(libookinComments.ajaxUrl, {
                    action: 'rate_comment',
                    nonce: libookinComments.nonce,
                    comment_id: commentId
                });

                if (response.success) {
                    actionItem.find('.count').text(response.data.count);
                    actionItem.addClass('rated');
                } else {
                    // Handle error response - update count and show message
                    if (response.data && response.data.count !== undefined) {
                        actionItem.find('.count').text(response.data.count);
                    }
                    if (response.data && response.data.message) {
                        alert(response.data.message);
                    } else {
                        alert(response.data);
                    }
                }
            } catch (error) {
                alert(error.message);
            }
        }

        showReportDialog(event) {
            const actionItem = $(event.currentTarget);
            const commentId = actionItem.data('comment-id');

            // Create modal overlay
            const modalOverlay = $(`
                <div class="libookin-modal-overlay" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.5);
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                ">
                </div>
            `);

            // Create modal dialog
            const modalDialog = $(`
                <div class="libookin-modal-dialog" style="
                    background: white;
                    padding: 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
                    max-width: 400px;
                    width: 90%;
                    position: relative;
                ">
                    <h3 style="margin-top: 0; margin-bottom: 15px;">${libookinComments.i18n.reportComment}</h3>
                    <select name="report_reason" style="
                        width: 100%;
                        padding: 8px;
                        margin-bottom: 15px;
                        border: 1px solid #ddd;
                        border-radius: 4px;
                    ">
                        <option value="">${libookinComments.i18n.selectReason}</option>
                        <option value="inappropriate">${libookinComments.i18n.inappropriate}</option>
                        <option value="spam">${libookinComments.i18n.spam}</option>
                        <option value="questionable_link">${libookinComments.i18n.questionableLink}</option>
                    </select>
                    <div class="buttons" style="
                        display: flex;
                        gap: 10px;
                        justify-content: flex-end;
                    ">
                        <button type="button" class="button cancel" style="
                            padding: 8px 16px;
                            border: 1px solid #ddd;
                            background: #f8f9fa;
                            border-radius: 4px;
                            cursor: pointer;
                        ">${libookinComments.i18n.cancel}</button>
                        <button type="button" class="button submit" style="
                            padding: 8px 16px;
                            border: 1px solid #007cba;
                            background: #007cba;
                            color: white;
                            border-radius: 4px;
                            cursor: pointer;
                        ">${libookinComments.i18n.submit}</button>
                    </div>
                </div>
            `);

            // Append modal to body
            modalOverlay.append(modalDialog);
            $('body').append(modalOverlay);

            // Handle close events
            const closeModal = () => {
                modalOverlay.remove();
            };

            modalOverlay.on('click', (e) => {
                if (e.target === modalOverlay[0]) {
                    closeModal();
                }
            });

            modalDialog.find('.cancel').on('click', closeModal);
            modalDialog.find('.submit').on('click', () => this.submitReport(commentId, modalDialog, closeModal));
        }

        async submitReport(commentId, modalDialog, closeModal) {
            const reason = modalDialog.find('select[name="report_reason"]').val();
            if (!reason) {
                alert(libookinComments.i18n.selectReasonError);
                return;
            }

            try {
                const response = await $.post(libookinComments.ajaxUrl, {
                    action: 'report_comment',
                    nonce: libookinComments.nonce,
                    comment_id: commentId,
                    reason: reason
                });

                if (response.success) {
                    closeModal();
                    alert(response.data);
                } else {
                    alert(response.data);
                }
            } catch (error) {
                console.error('Error reporting comment:', error);
                alert(error.message);
            }
        }
    }

    // Comment filtering class
    class CommentFiltering {
        constructor() {
            this.setupEventListeners();
        }

        setupEventListeners() {
            $('.comment-sort-select').on('change', (e) => this.filterComments());
            $('.sentiment-filter-select').on('change', (e) => this.filterComments());
            
            // Handle pagination clicks
            $(document).on('click', '.pagination-link', (e) => {
                e.preventDefault();
                const href = $(e.currentTarget).attr('href');
                if (href) {
                    // Extract page number from URL
                    const url = new URL(href, window.location.origin);
                    const page = url.searchParams.get('review_page');
                    if (page) {
                        this.filterComments(parseInt(page));
                    }
                }
            });
        }

        async filterComments(page = 1) {
            const sort = $('.comment-sort-select').val();
            const sentiment = $('.sentiment-filter-select').val();
            
            // Get product ID using helper function
            const productId = getProductId();
           
            try {
                const response = await $.post(libookinComments.ajaxUrl, {
                    action: 'filter_comments',
                    nonce: libookinComments.nonce,
                    product_id: productId,
                    sort: sort,
                    sentiment: sentiment,
                    page: page
                });

                if (response.success) {
                    $('#comments-list').html(response.data.html);
                    // Update review count
                    $('.review-stats strong').text(response.data.count + ' Reviews');
                    
                    // Update URL with page parameter (without page reload)
                    const url = new URL(window.location);
                    if (page > 1) {
                        url.searchParams.set('review_page', page);
                    } else {
                        url.searchParams.delete('review_page');
                    }
                    window.history.replaceState({}, '', url);
                    
                    // Scroll to reviews section
                    $('html, body').animate({
                        scrollTop: $('.woocommerce-tabs').offset().top - 100
                    }, 500);
                } else {
                    console.error('Error filtering comments:', response.data);
                }
            } catch (error) {
                console.error('Error filtering comments:', error);
            }
        }
    }

    // Initialize components when document is ready
    $(document).ready(() => {
        if ($('.voice-comment-button').length) {
            new VoiceRecorder();
        }
        if ($('#comment').length) {
            new WordCount();
        }
        new CommentRating();
        const commentFiltering = new CommentFiltering();
        
        // Handle URL parameters on page load
        const urlParams = new URLSearchParams(window.location.search);
        const reviewPage = urlParams.get('review_page');
        if (reviewPage && reviewPage > 1) {
            commentFiltering.filterComments(parseInt(reviewPage));
        }
    });

})(jQuery);
