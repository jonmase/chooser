<?php
namespace App\Controller\Component;

use Cake\Controller\Component;

class SessionDataComponent extends Component
{
    public function getChoiceId() {
        $choiceId = $this->getController()->getRequest()->getSession()->read('choiceId');
        
        return $choiceId;
    }
    
    public function getLtiTool() {
        $tool = $this->getController()->getRequest()->getSession()->read('tool');
        
        return $tool;
    }
}
