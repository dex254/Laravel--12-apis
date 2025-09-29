@include('API.Dashboard.header')
<div class="page-content">
    <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
        <div class="flex-grow-1">
            <h4 class="fs-18 text-uppercase fw-bold mb-0">Denis AI</h4>
        </div>
        <div class="text-end">
            <ol class="breadcrumb m-0 py-0">
                <li class="breadcrumb-item"><a href="#">Ask </a></li>
                <li class="breadcrumb-item"><a href="#">Get an instant answer</a></li>
                <li class="breadcrumb-item active">Feel free to ask my agent</li>
            </ol>
        </div>
    </div>

    <style>
        .chat-container {
            width: 100%;
            max-width: 800px;
            height: 80vh;
            margin: 20px auto;
            background: #fffaf0;
            border-radius: 6px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 3px solid #4a773c;
        }

        .chat-header {
            background: linear-gradient(135deg, #4a773c, #8b5e3c, #daa520);
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .chat-header span {
            display: block;
            font-size: 0.85rem;
            font-weight: normal;
            margin-top: 5px;
        }

        #chat-window {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
            background: #fffaf0;
            display: flex;
            flex-direction: column;
        }

        .typing-indicator {
            display: none;
            align-self: flex-start;
            margin: 10px 0;
        }
        .typing-indicator .dots {
            display: inline-block;
            width: 8px;
            height: 8px;
            margin: 0 3px;
            background-color: #daa520;
            border-radius: 50%;
            animation: blink 1.4s infinite both;
        }
        .typing-indicator .dots:nth-child(2) {
            animation-delay: .2s;
        }
        .typing-indicator .dots:nth-child(3) {
            animation-delay: .4s;
        }
        @keyframes blink {
            0% { opacity: .2; }
            20% { opacity: 1; }
            100% { opacity: .2; }
        }

        .message {
            margin-bottom: 10px;
            padding: 10px;
            border-radius: 4px;
            max-width: 100%;
            word-wrap: break-word;
        }

        .message.user {
            background: #4a773c;
            color: white;
            align-self: flex-end;
        }

        .message.ai {
            background: #daa520;
            color: #3b2f2f;
            align-self: flex-start;
        }

        .message.error {
            background: #ffdddd;
            color: #8b0000;
            align-self: center;
        }

        .message small {
            display: block;
            font-size: 0.7rem;
            margin-top: 5px;
            color: #333;
        }

        form {
            display: flex;
            padding: 10px;
            background: #eee;
            border-top: 2px solid #8b5e3c;
        }

        textarea {
            flex: 1;
            resize: none;
            border-radius: 4px;
            padding: 10px;
            border: 1px solid #8b5e3c;
            font-size: 1rem;
        }

        button {
            margin-left: 10px;
            padding: 0 20px;
            background: #4a773c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }

        button:disabled {
            background: #9dbfa2;
            cursor: not-allowed;
        }

        .icon-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            padding: 0;
            font-size: 1.2rem;
        }

        @media (max-width: 768px) {
            .chat-container {
                max-width: 100%;
                height: 75vh;
            }
        }
    </style>

    <div class="chat-container">
        <div class="chat-header">
            Dennis AI Agent
            <span>This AI solves your problems instantly!</span>
        </div>

        <div id="chat-window">
            @foreach($messages ?? [] as $m)
                <div class="message user">
                    {{ $m->user_prompt }}
                    <small>{{ Auth::guard('api')->user()->name}}- {{ $m->created_at->diffForHumans() }}</small>
                </div>
                <div class="message ai">
                    {!! nl2br(e($m->ai_response)) !!}
                    <small>Dennis AI</small>
                </div>
            @endforeach
            <div class="typing-indicator" id="typing-indicator">
                <span class="dots"></span>
                <span class="dots"></span>
                <span class="dots"></span>
            </div>
        </div>

        <form id="ask-form" enctype="multipart/form-data">
            @csrf
            <textarea id="prompt" rows="2" placeholder="Type your question..."></textarea>

            <input type="file" id="file-input" name="files[]" style="display:none" multiple accept="image/*,audio/*,.pdf,.doc,.docx" />

            <button type="button" class="icon-btn" id="file-btn">+</button>
            <button type="button" class="icon-btn" id="mic-btn">🎤</button>
            <button type="submit" id="send-btn">Ask</button>
        </form>
    </div>

<script>
const fileBtn = document.getElementById('file-btn');
const fileInput = document.getElementById('file-input');
fileBtn.addEventListener('click', () => fileInput.click());

let mediaRecorder, audioChunks = [];
const micBtn = document.getElementById('mic-btn');
micBtn.addEventListener('click', async () => {
    if (!mediaRecorder || mediaRecorder.state === 'inactive') {
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream);
            audioChunks = [];
            mediaRecorder.ondataavailable = e => audioChunks.push(e.data);
            mediaRecorder.onstop = () => {
                const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                const file = new File([audioBlob], 'recording.webm');
                const dt = new DataTransfer();
                dt.items.add(file);
                for (let f of fileInput.files) dt.items.add(f);
                fileInput.files = dt.files;
            };
            mediaRecorder.start();
            micBtn.style.background = '#daa520';
        }
    } else {
        mediaRecorder.stop();
        micBtn.style.background = '#4a773c';
    }
});

document.getElementById('ask-form').addEventListener('submit', async function(e){
    e.preventDefault();
    const btn = document.getElementById('send-btn');
    btn.disabled = true;

    const prompt = document.getElementById('prompt').value.trim();
    const token = document.querySelector('input[name="_token"]').value;
    const files = fileInput.files;

    if(!prompt && files.length === 0){ btn.disabled = false; return; }

    const cw = document.getElementById('chat-window');
    const typingIndicator = document.getElementById('typing-indicator');

    // show dots while thinking
    typingIndicator.style.display = 'flex';
    cw.scrollTop = cw.scrollHeight;

    const formData = new FormData();
    formData.append('prompt', prompt);
    for(let i=0; i<files.length; i++){
        formData.append('files[]', files[i]);
    }

    try {
        const res = await fetch("{{ route('ai.ask') }}", {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': token},
            body: formData
        });

        const json = await res.json();
        typingIndicator.style.display = 'none';

        if(res.ok){
            const userDiv = document.createElement('div');
            userDiv.classList.add('message','user');
            userDiv.innerHTML = `${prompt || '[File uploaded]'}<small>You - just now</small>`;
            cw.appendChild(userDiv);

            const aiDiv = document.createElement('div');
            aiDiv.classList.add('message','ai');
            aiDiv.innerHTML = `${json.answer}<small>Dennis AI</small>`;
            cw.appendChild(aiDiv);
        } else {
            const errorDiv = document.createElement('div');
            errorDiv.classList.add('message','error');
            errorDiv.textContent = json.error || 'Error occurred';
            cw.appendChild(errorDiv);
        }
        cw.scrollTop = cw.scrollHeight;
        document.getElementById('prompt').value = '';
        fileInput.value = '';
    } catch(err){
        typingIndicator.style.display = 'none';
        const errorDiv = document.createElement('div');
        errorDiv.classList.add('message','error');
        errorDiv.textContent = 'Network error or server error';
        cw.appendChild(errorDiv);
        console.error(err);
    } finally {
        btn.disabled = false;
    }
});
</script>

@include('API.Dashboard.footer')
