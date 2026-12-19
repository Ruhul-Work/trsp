 <script>
     (function() {
         class MyChatWidget {
             constructor(config = {}) {
                 this.config = {
                     botName: 'TRSP AI',
                     subtitle: 'English হবে অনেক সোজা',
                     logo: 'https://englishmoja.com/theme/frontend/assets/img/logo/Logo.webp',
                     primaryGradient: 'linear-gradient(115deg, #b91010 0%, #417804 100%);',
                     primaryColor: '#10b981',
                     apiEndpoint: '{{ env('BOT_URL') }}', // .env থেকে লিংক আসবে
                 };

                 this.isOpen = false;
                 this.userData = null;
                 this.init();
             }

             init() {
                 this.injectStyles();
                 this.injectHTML();
                 this.loadDataFromCookies();
                 this.bindEvents();
                 this.renderState();
             }

             setCookie(name, value, days) {
                 let expires = "";
                 if (days) {
                     let date = new Date();
                     date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                     expires = "; expires=" + date.toUTCString();
                 }
                 document.cookie = name + "=" + encodeURIComponent(value) + expires + "; path=/";
             }

             getCookie(name) {
                 let nameEQ = name + "=";
                 let ca = document.cookie.split(';');
                 for (let i = 0; i < ca.length; i++) {
                     let c = ca[i];
                     while (c.charAt(0) == ' ') c = c.substring(1, c.length);
                     if (c.indexOf(nameEQ) == 0) return decodeURIComponent(c.substring(nameEQ.length, c.length));
                 }
                 return null;
             }

             loadDataFromCookies() {
                 const userCookie = this.getCookie('em_user_data');
                 if (userCookie) {
                     try {
                         this.userData = JSON.parse(userCookie);
                     } catch (e) {}
                 }
             }

             injectStyles() {
                 const styleId = 'my-chat-widget-styles';
                 if (document.getElementById(styleId)) return;
                 const style = document.createElement('style');
                 style.id = styleId;
                 style.innerHTML = `
                        @import url("[https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css](https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css)");
                         @media (max-width: 768px) {.my-cw-container {bottom: 80px !important;right: 15px;}}
                        .my-cw-container { position: fixed; bottom: 20px; right: 20px; width: 380px; max-width: 90vw; z-index: 999999; font-family: system-ui, -apple-system, sans-serif; display: flex; flex-direction: column; align-items: flex-end; }
                        .my-cw-container * { box-sizing: border-box; margin: 0; padding: 0; }
                        .my-cw-window { width: 100%; height: 550px; max-height: 85vh; background: #fff; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); display: flex; flex-direction: column; overflow: hidden; margin-bottom: 15px; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); transform-origin: bottom right; }
                        .my-cw-window.closed { transform: scale(0.5) translateY(50px); opacity: 0; pointer-events: none; }
                        .my-cw-window.open { transform: scale(1) translateY(0); opacity: 1; pointer-events: all; }
                        
                        /* Header */
                        .my-cw-header { background: ${this.config.primaryGradient}; color: white; padding: 15px; display: flex; justify-content: space-between; align-items: flex-start; }
                        .my-cw-header-info { display: flex; align-items: center; gap: 12px; max-width: 85%; }
                        .my-cw-header-info img { width: 45px; height: 45px; border-radius: 50%; background: white; padding: 2px; object-fit: contain; }
                        .my-cw-header-text h3 { font-size: 16px; font-weight: 700; margin-bottom: 4px; line-height: 1.2; }
                        .my-cw-header-text p { font-size: 11px; opacity: 0.9; line-height: 1.4; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
                        .my-cw-close-btn { background: none; border: none; color: white; cursor: pointer; font-size: 20px; padding: 0; margin-top: 2px; }
                        
                        /* Pre-Chat Form */
                        .my-cw-prechat { flex-grow: 1; padding: 30px 20px; background-color: #f8f9fa; display: none; flex-direction: column; justify-content: center; }
                        .my-cw-prechat.active { display: flex; }
                        .my-cw-prechat h4 { font-size: 16px; font-weight: 600; text-align: center; margin-bottom: 20px; color: #333; }
                        .my-cw-input-field { width: 100%; padding: 12px 15px; margin-bottom: 15px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; outline: none; transition: border 0.2s; }
                        .my-cw-input-field:focus { border-color: ${this.config.primaryColor}; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2); }
                        .my-cw-submit-btn { width: 100%; padding: 12px; background: ${this.config.primaryGradient}; color: white; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; transition: opacity 0.2s; }
                        .my-cw-submit-btn:hover { opacity: 0.9; }
                        .my-cw-submit-btn:disabled { opacity: 0.7; cursor: not-allowed; }
                        
                        /* Chat Area */
                        .my-cw-chat-area { flex-grow: 1; display: none; flex-direction: column; overflow: hidden; background-color: #f8f9fa; }
                        .my-cw-chat-area.active { display: flex; }
                        .my-cw-body { flex-grow: 1; padding: 15px; overflow-y: auto; scroll-behavior: smooth; }
                        .my-cw-body::-webkit-scrollbar { width: 6px; }
                        .my-cw-body::-webkit-scrollbar-track { background: transparent; }
                        .my-cw-body::-webkit-scrollbar-thumb { background: #adb5bd; border-radius: 10px; }
                        
                        /* Message Rows */
                        .my-cw-msg-row { display: flex; margin-bottom: 18px; animation: slideUp 0.3s ease; }
                        @keyframes slideUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
                        .my-cw-msg-row.bot { justify-content: flex-start; align-items: flex-end; }
                        .my-cw-msg-row.user { justify-content: flex-end; align-items: flex-end; }
                        
                        /* Avatars */
                        .my-cw-avatar { width: 28px; height: 28px; border-radius: 50%; margin-right: 10px; object-fit: contain; background: white; padding: 2px; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }

                        /* Bubbles */
                        .my-cw-bubble { max-width: 82%; padding: 12px 16px; border-radius: 16px; font-size: 14.5px; line-height: 1.5; word-wrap: break-word; }
                        
                        /* User Bubble */
                        .my-cw-bubble.user { background: ${this.config.primaryGradient}; color: white; border-bottom-right-radius: 4px; box-shadow: 0 2px 5px rgba(16, 185, 129, 0.2); }
                        
                        /* Upgraded Bot Bubble CSS */
                        .my-cw-bubble.bot { 
                            background: #ffffff; 
                            border: 1px solid #e2e8f0; 
                            color: #1e293b; /* Darker, softer text color */
                            border-bottom-left-radius: 4px; 
                            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); 
                        }
                        .my-cw-bubble.bot strong, .my-cw-bubble.bot b { color: #0f172a; font-weight: 600; }
                        .my-cw-bubble.bot p { margin-bottom: 10px; }
                        .my-cw-bubble.bot p:last-child { margin-bottom: 0; }
                        .my-cw-bubble.bot a { color: ${this.config.primaryColor}; text-decoration: none; font-weight: 500; }
                        .my-cw-bubble.bot a:hover { text-decoration: underline; }
                        .my-cw-bubble.bot ul, .my-cw-bubble.bot ol { padding-left: 20px; margin-top: 8px; margin-bottom: 8px; }
                        .my-cw-bubble.bot li { margin-bottom: 4px; }
                        .my-cw-bubble.bot li:last-child { margin-bottom: 0; }
                        
                        /* Footer & Input */
                        .my-cw-footer { padding: 12px 12px; border-top: 1px solid #e9ecef; background: white; }
                        .my-cw-input-group { display: flex; background: #f1f3f5; border-radius: 30px; padding: 4px 4px 4px 15px; border: 1px solid transparent; transition: border 0.2s; }
                        .my-cw-input-group:focus-within { border-color: ${this.config.primaryColor}; background: white; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }
                        .my-cw-input { flex-grow: 1; border: none; background: transparent; padding: 8px 0; font-size: 14.5px; outline: none; }
                        .my-cw-send-btn { background: ${this.config.primaryGradient}; color: white; border: none; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: transform 0.2s; }
                        .my-cw-send-btn:hover { transform: scale(1.05); }
                        
                        /* Credit */
                        .my-cw-credit { text-align: center; padding: 8px; font-size: 11px; background-color: #f8f9fa; color: #6c757d; border-top: 1px solid #e9ecef; }
                        .my-cw-credit a { color: #475569; font-weight: 700; text-decoration: none; transition: color 0.2s; }
                        .my-cw-credit a:hover { color: ${this.config.primaryColor}; }
                        
                        /* Floating Toggle Button */
                        .my-cw-toggle { height: 55px; padding: 0 22px; border-radius: 28px; background: ${this.config.primaryGradient}; color: white; border: none; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4); cursor: pointer; display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 600; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); animation: pulse 2s infinite; z-index: 1000; }
                        .my-cw-toggle:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(16, 185, 129, 0.6); }
                        .my-cw-toggle.active { width: 55px; padding: 0; justify-content: center; border-radius: 50%; animation: none; }
                        .my-cw-toggle.active span { display: none; }
                        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); } 70% { box-shadow: 0 0 0 12px rgba(16, 185, 129, 0); } 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }
                        
                        /* Typing Indicator (Updated to match new Bot Bubble) */
                        .my-cw-typing-container { display: none; align-items: flex-end; margin-bottom: 18px; animation: slideUp 0.3s ease; padding: 0 15px; }
                        .my-cw-typing-container.active { display: flex; }
                        .my-cw-typing-bubble { background: #ffffff; padding: 14px 16px; border-radius: 16px; border-bottom-left-radius: 4px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); display: flex; gap: 5px; align-items: center; }
                        .dot { width: 6px; height: 6px; background-color: #94a3b8; border-radius: 50%; animation: bounce 1.4s infinite ease-in-out both; }
                        .dot:nth-child(1) { animation-delay: -0.32s; }
                        .dot:nth-child(2) { animation-delay: -0.16s; }
                        @keyframes bounce { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }
                    `;
                 document.head.appendChild(style);
             }

             injectHTML() {
                 this.container = document.createElement('div');
                 this.container.className = 'my-cw-container';

                 this.container.innerHTML = `
                        <div id="my-cw-window" class="my-cw-window closed">
                            <div class="my-cw-header">
                                <div class="my-cw-header-info">
                                    <img src="${this.config.logo}" alt="Logo">
                                    <div class="my-cw-header-text">
                                        <h3>${this.config.botName}</h3>
                                        <p style="color:white">${this.config.subtitle}</p>
                                    </div>
                                </div>
                                <button id="my-cw-close" class="my-cw-close-btn"><i class="bi bi-x-lg"></i></button>
                            </div>
                            
                            <div id="my-cw-prechat" class="my-cw-prechat">
                                <h4>চ্যাট শুরু করতে আপনার তথ্য দিন</h4>
                                <input type="text" id="my-cw-form-name" class="my-cw-input-field" placeholder="আপনার নাম">
                                <input type="tel" id="my-cw-form-phone" class="my-cw-input-field" placeholder="আপনার ফোন নম্বর (যেমন: 017...)">
                                <button id="my-cw-start-btn" class="my-cw-submit-btn">চ্যাট শুরু করুন</button>
                            </div>

                            <div id="my-cw-chat-area" class="my-cw-chat-area">
                                <div id="my-cw-body" class="my-cw-body"></div>
                                
                                <div id="my-cw-typing" class="my-cw-typing-container">
                                    <img src="${this.config.logo}" class="my-cw-avatar" alt="Bot">
                                    <div class="my-cw-typing-bubble">
                                        <div class="dot"></div><div class="dot"></div><div class="dot"></div>
                                    </div>
                                </div>

                                <div class="my-cw-footer">
                                    <div class="my-cw-input-group" style="display:flex;align-items:center;border:1px solid #00c48c;border-radius:30px;padding:4px;">
                                        <input type="text" id="my-cw-input" class="my-cw-input" placeholder="মেসেজ লিখুন..." autocomplete="off" style="flex:1;height:44px;border:none;outline:none;padding:0 15px;">
                                        <button id="my-cw-send" class="my-cw-send-btn" style="width:44px;height:44px;border:none;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                                            <i class="fa-solid fa fa-paper-plane"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="my-cw-credit">
                                Powered by <a href="https://bintelfuturetech.com/" target="_blank">BINTEL FUTURE TECH</a>
                            </div>
                        </div>

                        <button id="my-cw-toggle" class="my-cw-toggle">
                            <i id="my-cw-toggle-icon" class="fa-solid fa fa-paper-plane"></i>
                            <span id="my-cw-toggle-text">TRSP AI</span>
                        </button>
                    `;

                 document.body.appendChild(this.container);

                 this.ui = {
                     window: document.getElementById('my-cw-window'),
                     toggleBtn: document.getElementById('my-cw-toggle'),
                     toggleIcon: document.getElementById('my-cw-toggle-icon'),
                     toggleText: document.getElementById('my-cw-toggle-text'),
                     closeBtn: document.getElementById('my-cw-close'),
                     preChat: document.getElementById('my-cw-prechat'),
                     chatArea: document.getElementById('my-cw-chat-area'),
                     body: document.getElementById('my-cw-body'),
                     input: document.getElementById('my-cw-input'),
                     sendBtn: document.getElementById('my-cw-send'),
                     typing: document.getElementById('my-cw-typing'),
                     formName: document.getElementById('my-cw-form-name'),
                     formPhone: document.getElementById('my-cw-form-phone'),
                     startBtn: document.getElementById('my-cw-start-btn')
                 };
             }

             bindEvents() {
                 this.ui.toggleBtn.addEventListener('click', () => this.toggleWindow());
                 this.ui.closeBtn.addEventListener('click', () => this.toggleWindow());
                 this.ui.startBtn.addEventListener('click', () => this.handlePreChatSubmit());
                 this.ui.sendBtn.addEventListener('click', () => this.handleSend());
                 this.ui.input.addEventListener('keypress', (e) => {
                     if (e.key === 'Enter') this.handleSend();
                 });
             }

             async renderState() {
                 if (this.userData && this.userData.name && this.userData.phone && this.userData
                     .conversation_id) {
                     this.ui.preChat.classList.remove('active');
                     this.ui.chatArea.classList.add('active');
                     this.ui.body.innerHTML = '';

                     try {
                         const response = await fetch(this.config.apiEndpoint, {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json'
                             },
                             body: JSON.stringify({
                                 action: 'get_history',
                                 conversation_id: this.userData.conversation_id
                             })
                         });

                         const data = await response.json();

                         if (data.status === 'success' && data.history.length > 0) {
                             data.history.forEach(msg => {
                                 const isHtml = (msg.sender === 'bot');
                                 this.appendMessageToDOM(msg.message, msg.sender, isHtml);
                             });
                         } else {
                             //const welcomeMsg = `আসসালামু আলাইকুম <strong>${this.userData.name}</strong>!<br>দয়া করে আপনার সমস্যা বা প্রশ্ন শেয়ার করুন। আমরা দ্রুত আপনার সমস্যার সমাধানে কাজ শুরু করব।`;
                             const welcomeMsg =
                                 `আসসালামু আলাইকুম <strong>${this.userData.name}</strong>! <br><br>আমি <b>TRSP AI</b>। আমাদের ওয়েবসাইটে আপনাকে স্বাগতম! 🌟 <br><br>আমি আপনাকে কীভাবে সাহায্য করতে পারি?`;
                             this.appendMessageToDOM(welcomeMsg, 'bot', true);
                         }
                         this.scrollToBottom();
                     } catch (error) {
                         console.error("History fetch error:", error);
                     }
                 } else {
                     this.ui.preChat.classList.add('active');
                     this.ui.chatArea.classList.remove('active');
                 }
             }

             async handlePreChatSubmit() {
                 const name = this.ui.formName.value.trim();
                 const phone = this.ui.formPhone.value.trim();

                 if (!name || !phone) {
                     alert("অনুগ্রহ করে আপনার নাম এবং ফোন নম্বর লিখুন।");
                     return;
                 }

                 const phoneRegex = /^(?:\+88|88)?(01[3-9]\d{8})$/;
                 if (!phoneRegex.test(phone)) {
                     alert("দয়া করে সঠিক বাংলাদেশি ফোন নম্বর দিন (যেমন: 01712345678)");
                     return;
                 }

                 const originalBtnText = this.ui.startBtn.innerHTML;
                 this.ui.startBtn.innerHTML = 'অপেক্ষা করুন...';
                 this.ui.startBtn.disabled = true;

                 try {
                     const response = await fetch(this.config.apiEndpoint, {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json'
                         },
                         body: JSON.stringify({
                             action: 'start',
                             name: name,
                             phone: phone
                         })
                     });

                     const data = await response.json();

                     if (data.status === 'success' && data.conversation_id) {
                         this.userData = {
                             name: name,
                             phone: phone,
                             conversation_id: data.conversation_id
                         };
                         this.setCookie('em_user_data', JSON.stringify(this.userData), 30);
                         this.renderState();
                     } else {
                         alert("সার্ভার এরর! চ্যাট শুরু করা যাচ্ছে না।");
                     }
                 } catch (error) {
                     alert("নেটওয়ার্ক সমস্যা। অনুগ্রহ করে আবার চেষ্টা করুন।");
                 } finally {
                     this.ui.startBtn.innerHTML = originalBtnText;
                     this.ui.startBtn.disabled = false;
                 }
             }

             toggleWindow() {
                 this.isOpen = !this.isOpen;
                 if (this.isOpen) {
                     this.ui.window.classList.remove('closed');
                     this.ui.window.classList.add('open');
                     this.ui.toggleBtn.classList.add('active');
                     this.ui.toggleIcon.classList.remove('bi-chat-dots-fill');
                     this.ui.toggleIcon.classList.add('bi-x-lg');
                     if (this.userData && this.userData.conversation_id) {
                         setTimeout(() => this.ui.input.focus(), 300);
                     }
                 } else {
                     this.ui.window.classList.remove('open');
                     this.ui.window.classList.add('closed');
                     this.ui.toggleBtn.classList.remove('active');
                     this.ui.toggleIcon.classList.remove('bi-x-lg');
                     this.ui.toggleIcon.classList.add('bi-chat-dots-fill');
                 }
             }

             async handleSend() {
                 const text = this.ui.input.value.trim();
                 if (!text || !this.userData || !this.userData.conversation_id) return;

                 this.appendMessageToDOM(text, 'user', false);
                 this.ui.input.value = '';

                 this.ui.typing.classList.add('active');
                 this.scrollToBottom();

                 try {
                     const response = await fetch(this.config.apiEndpoint, {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json'
                         },
                         body: JSON.stringify({
                             action: 'chat',
                             conversation_id: this.userData.conversation_id,
                             message: text
                         })
                     });

                     const data = await response.json();
                     this.ui.typing.classList.remove('active');

                     if (data.status === 'success') {
                         this.appendMessageToDOM(data.reply, 'bot', true);
                     } else {
                         this.appendMessageToDOM("দুঃখিত, কোনো ত্রুটি হয়েছে।", 'bot', false);
                     }
                 } catch (error) {
                     this.ui.typing.classList.remove('active');
                     this.appendMessageToDOM("সার্ভারের সাথে যোগাযোগ করা যাচ্ছে না।", 'bot', false);
                 }
             }

             appendMessageToDOM(text, sender, isHtml) {
                 const row = document.createElement('div');
                 row.className = `my-cw-msg-row ${sender}`;

                 let avatarHtml = '';
                 if (sender === 'bot') {
                     avatarHtml = `<img src="${this.config.logo}" class="my-cw-avatar" alt="Bot">`;
                 }

                 const content = (isHtml || sender === 'bot') ? text : this.escapeHTML(text);

                 row.innerHTML = `
                        ${avatarHtml}
                        <div class="my-cw-bubble ${sender}">${content}</div>
                    `;

                 this.ui.body.appendChild(row);
                 this.scrollToBottom();
             }

             scrollToBottom() {
                 this.ui.body.scrollTop = this.ui.body.scrollHeight;
             }

             escapeHTML(str) {
                 return document.createElement('div').appendChild(document.createTextNode(str)).parentNode
                     .innerHTML;
             }
         }

         window.addEventListener('load', () => {
             new MyChatWidget();
         });
     })();
 </script>
