<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Livewire\Component;
use App\Models\{ChatMessage, User};
use App\Events\MessageSent;


class Chat extends Component
{
    public $users;
    public $selectedUser;
    public $messages;
    public $newMessage;
    public $loginID;



    public function mount()
    {
        $this->users = User::where('id', '!=', Auth::id())->latest()->get();
        $selectedUserId = session('selected_user_id');
        $this->selectedUser = $selectedUserId ? User::find($selectedUserId) : $this->users->first();
        $this->loadMessages();
        $this->loginID = Auth::id();
    }
    public function selectUser($id)
    {
        $this->selectedUser = User::find($id);
        $this->loadMessages();
        session(['selected_user_id' => $id]);
    }
    public function loadMessages()
    {
        if (!$this->selectedUser) return;

        $this->messages = ChatMessage::where(function ($query) {
            $query->where('sender_id', Auth::id())
                ->where('receiver_id', $this->selectedUser->id);
        })->orWhere(function ($query) {
            $query->where('sender_id', $this->selectedUser->id)
                ->where('receiver_id', Auth::id());
        })->get();
    }
    public function updateNewMessage(){
        $this->dispatch("userTyping", UserID: $this->loginID , UserName: Auth::id() , SelectedUserID: $this->selectedUser->id);
    }

    public function sendMessage(Request $request)
    {
        if ($this->newMessage != null) {
            $message = ChatMessage::create([
                "sender_id" => Auth::id(),
                "receiver_id" => $this->selectedUser->id,
                "message" => $this->newMessage
            ]);

            $this->messages->push($message);
            $this->newMessage = '';
            broadcast(new MessageSent($message));
        }
    }
    public function getListeners()
    {
        return [
            "echo-private:chat." . $this->loginID . ",MessageSent" => 'receiveMessage'
        ];
    }
    public function receiveMessage($payload)
    {
        $messageObj = ChatMessage::find($payload['id']);
        if ($messageObj && $messageObj->sender_id == $this->selectedUser->id) {
            $this->messages->push($messageObj);
        }
    }

public function clearChat()
{
    if (!$this->selectedUser) return;

    // امسح كل الرسائل بين المستخدمين
    ChatMessage::where(function($query) {
        $query->where('sender_id', Auth::id())
              ->where('receiver_id', $this->selectedUser->id);
    })->orWhere(function($query) {
        $query->where('sender_id', $this->selectedUser->id)
              ->where('receiver_id', Auth::id());
    })->delete();

    // افرغ المصفوفة في الواجهة
    $this->messages = collect();
}

    public function render()
    {
        return view('livewire.chat');
    }
}
