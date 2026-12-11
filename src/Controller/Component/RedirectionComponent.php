<?php
namespace App\Controller\Component;

use Cake\Controller\Component;


class RedirectionComponent extends Component
{
    public function goToDashboardOrView($choiceId = null, $tool = null) {
        $Controller = $this->_registry->getController();
        if(!$choiceId || !$tool) {
            if(!$choiceId) {
                $choiceId = $Controller->SessionData->getChoiceId();
            }
            
            if(!$tool) {
                $tool = $Controller->SessionData->getLtiTool();
            }
        }
        
        //Redirect users with more than view role to Choice dashboard page
        $ChoicesUsers = $Controller->fetchTable('ChoicesUsers');
        $userId = $Controller->Authentication->getIdentity()?->get('id');
        if($ChoicesUsers->isMoreThanViewer($choiceId, $userId, $tool)) {
            $Controller->redirect(['controller' => 'choices', 'action' => 'dashboard']);
        }
        //Redirect users with view role to Choice view page
        else {
            $Controller->redirect(['controller' => 'options', 'action' => 'view']);
        }
    }
}
