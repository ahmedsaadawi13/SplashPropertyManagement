<?php
// FILE: /app/controllers/NotificationController.php

class NotificationController extends Controller
{
    private function layout()
    {
        return Auth::hasRole(array('tenant_user', 'owner_user')) ? 'portal' : 'default';
    }

    public function index()
    {
        $this->requireAuth();
        if (!Auth::tenantId()) {
            Response::redirect('/');
        }
        $n = new Notification();
        $this->render('notifications/index', array('title' => 'Notifications', 'notifications' => $n->forUser(Auth::id())), $this->layout());
    }

    public function read($id)
    {
        $this->requireAuth();
        $this->guardPost(true);
        $n = new Notification();
        $n->markRead($id, Auth::id());
        Response::redirect('/notifications');
    }

    public function readAll()
    {
        $this->requireAuth();
        $this->guardPost(true);
        $n = new Notification();
        $n->markAllRead(Auth::id());
        $this->success('All notifications marked as read.', '/notifications');
    }
}
