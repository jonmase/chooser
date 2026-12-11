<?php
namespace App\Controller;

use App\Controller\AppController;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\InternalErrorException;

/**
 * ShortlistedOptions Controller
 *
 * @property \App\Model\Table\ShortlistedOptionsTable $ShortlistedOptions
 */
class ShortlistedOptionsController extends AppController
{
    /**
     * Favourite method
     *
     * @return \Cake\Http\Response|void Redirects on successful add, renders view otherwise.
     * @throws \Cake\Http\Exception\ForbiddenException If user is not a Viewer
	 * @throws \Cake\Http\Exception\InternalErrorException When save fails.
     * @throws \Cake\Http\Exception\MethodNotAllowedException When invalid method is used.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When instance record not found.
     */
    public function favourite($action = 'add', $instanceId = null, $choicesOptionId = null)
    {
        $this->request->allowMethod(['post']);
        if(!$instanceId || !$choicesOptionId) {
            throw new InternalErrorException(__('Problem with saving favourite - missing information'));
        }
        
        $instance = $this->ShortlistedOptions->ChoosingInstances->get($instanceId);
        
        //Make sure this user is allowed to view this choice
        $choiceId = $this->SessionData->getChoiceId();
        $currentUserId = $this->Authentication->getIdentity()?->get('id');
        $tool = $this->SessionData->getLtiTool();
        
        $isViewer = $this->ShortlistedOptions->ChoicesOptions->Choices->ChoicesUsers->isViewer($choiceId, $currentUserId, $tool);
        if(empty($isViewer)) {
            throw new ForbiddenException(__('Not permitted to add favourites for this Choice.'));
        }
        
        $data = [
            'user_id' => $this->Authentication->getIdentity()?->get('id'),
            'choosing_instance_id' => $instanceId,
            'choices_option_id' => $choicesOptionId,
        ];
        
        //Check whether this user/instance/choice_option combo already exists
        $shortlistedOptionQuery = $this->ShortlistedOptions->find('all', [
            'conditions' => $data,
        ]);
        
        if($action === 'delete') {
            if($shortlistedOptionQuery->all()->isEmpty()) {
                $this->set('response', 'No favourite to delete');
            }
            else {
                $shortlistedOption = $shortlistedOptionQuery->first();

                if ($this->ShortlistedOptions->delete($shortlistedOption)) {
                    $this->set('response', 'Favourite deleted');
                } else {
                    throw new InternalErrorException(__('Problem with deleting favourite'));
                }
            }
        }
        else {
            if(!$shortlistedOptionQuery->all()->isEmpty()) {
                $this->set('response', 'Already a favourite');
            }
            else {
                $shortlistedOption = $this->ShortlistedOptions->newEntity($data);

                if ($this->ShortlistedOptions->save($shortlistedOption)) {
                    $this->set('response', 'Favourite added');
                } else {
                    throw new InternalErrorException(__('Problem with saving favourite'));
                }
            }
        }
    }
}
