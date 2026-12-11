<?php
namespace App\Controller;

use App\Controller\AppController;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\InternalErrorException;

/**
 * Choices Controller
 *
 * @property \App\Model\Table\ChoicesTable $Choices
 */
class ChoicesController extends AppController
{
    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('Security');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Redirection');
    }

    /**
     * Add method
     * Displays the Choices available to the current user (i.e. those they have admin rights over)
     * User can choose an available Choice (which then uses link method), create a new one
     * 
     * @return \Cake\Http\Response|null
     * @throws \Cake\Http\Exception\ForbiddenException If user is not Staff or Admin
     */
    public function add()
    {
        $session = $this->request->getSession();
        
        // Get the tool from the session
        $tool = $this->SessionData->getLtiTool();
        
        //Check that there is not already a Choice associated with this context
        if($choiceContext = $this->Choices->ChoicesLtiContext->getContextChoice($tool)) {
            $this->Redirection->goToDashboardOrView($choiceContext->choice_id, $tool);
        }
        
        //Make sure that the user is Staff or Admin
        if(!$this->Choices->ChoicesUsers->isLTIStaffOrAdmin($tool)) {
            throw new ForbiddenException(__('Not permitted to create Choice link.'));
        }
      
        //If request is post, process the posted data
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            //$data['private'] = (isset($data['indirect_access']) && $data['indirect_access'] === 'on')?false:true;
            
            //Associate the new Choice with the current user, with Admin permissions
            $data['users'] = [
                [
                    'id' => $this->Authentication->getIdentity()?->get('id'),
                    '_joinData' => ['admin' => true],
                ]
            ];
            
            //Associate the new Choice with the LTI context
            $data['choices_lti_context'] = [
                [
                    'lti_consumer_key' => $tool->consumer->getKey(),
                    'lti_context_id' => $tool->context->getId(),
                ]
            ];

            //Hydrate the Choice
            $choice = $this->Choices->newEntity($data, [
                'associated' => ['Users._joinData', 'ChoicesLtiContext']
            ]);
            
            //Save everything
            if($this->Choices->save($choice)) {
                //Add the choice to the session
                $session->write('choiceId', $choice->id);
                
                //Redirect to the Choice dashboard page
                $this->redirect(['controller' => 'choices', 'action' => 'dashboard']);
            }
            $this->Flash->error('The new Choice could not be saved. Please try again', ['key' => 'new-choice-error']);
        }
        
        //Get the existing Choices that this user has Admin rights on
        $choices = $this->Choices->getChoices($this->Authentication->getIdentity()?->get('id'), 'admin');
        $this->set(compact('choices'));
    }

    /**
     * Dashboard method
     * Displays Choice management options that are available to this user
     *
     * @return \Cake\Http\Response|null
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When choice record not found.
     */
    public function dashboard()
    {
        //Make sure the user has permissions beyond viewer for this Choice
        $choiceId = $this->SessionData->getChoiceId();
        $userId = $this->Authentication->getIdentity()?->get('id');
        $tool = $this->SessionData->getLtiTool();
        if(!$this->Choices->ChoicesUsers->isMoreThanViewer($choiceId, $userId, $tool)) {
            //If user is only viewer, redirect to the view page
            $this->redirect(['controller' => 'options', 'action' => 'view']);
        }
        
        //Get the choice
        $choice = $this->Choices->get($choiceId);
        
        //Get the sections to show
        $sections = $this->Choices->getDashboardSectionsForUser($choiceId, $userId, $tool);

        $this->set(compact('choice', 'sections'));
    }
    
    /**
     * form method
     * Create the options form for the Choice
     * 
     * @return \Cake\Http\Response|null
     * @throws \Cake\Http\Exception\ForbiddenException If user is not an Admin
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When choice record not found.
     */
    public function form() {
        //Make sure the user is an admin for this Choice
        $choiceId = $this->SessionData->getChoiceId();
        $userId = $this->Authentication->getIdentity()?->get('id');
        $tool = $this->SessionData->getLtiTool();
        $isAdmin = $this->Choices->ChoicesUsers->isAdmin($choiceId, $userId, $tool);
        if(!$isAdmin) {
            throw new ForbiddenException(__('Not permitted to edit the form for this Choice.'));
        }
        
        $purpose = 'edit';
        $choice = $this->Choices->getChoiceWithProcessedExtraFields($choiceId, $purpose);
        
        //Get the sections to show in the menu  bar
        $sections = $this->Choices->getDashboardSectionsForUser($choiceId, $userId);
        
        $this->set(compact('choice', 'sections'));
    }

    /**
     * formDefaults method
     * Save the settings for the defaults option form fields
     * 
     * @param string|null $id Choice id.
     * @return \Cake\Http\Response|null Sends success reponse message.
     * @throws \Cake\Http\Exception\ForbiddenException If user is not an Admin
     * @throws \Cake\Http\Exception\InternalErrorException When save fails.
     * @throws \Cake\Http\Exception\MethodNotAllowedException When invalid method is used.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When choice record not found.
     */
    public function formDefaults() {
        $this->request->allowMethod(['post']);
        $this->viewBuilder()->layout('ajax');
        
        //Make sure the user is an admin for this Choice
        $choiceId = $this->SessionData->getChoiceId();
        $userId = $this->Authentication->getIdentity()?->get('id');
        $tool = $this->SessionData->getLtiTool();
        $isAdmin = $this->Choices->ChoicesUsers->isAdmin($choiceId, $userId, $tool);
        if(!$isAdmin) {
            throw new ForbiddenException(__('Not permitted to edit the form for this Choice.'));
        }

        $choice = $this->Choices->get($choiceId);
        
        foreach($this->request->getData() as $field => $value) {
            $choice['use_' . $field] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }
        
        if($this->Choices->save($choice)) {
            $this->set('response', 'Default field settings saved');
        } 
        else {
            throw new InternalErrorException(__('Problem with saving default field settings'));
        }
    }

    /**
     * Link method
     * Link a Choice to the LTI Context
     * 
     * @return \Cake\Http\Response|null
     * @throws \Cake\Http\Exception\ForbiddenException If user is not Staff or Admin
     */
    public function link()
    {
        // Get the tool from the session
        $tool = $this->SessionData->getLtiTool();
        
        //Check that there is not already a Choice associated with this context
        if($choiceContext = $this->Choices->ChoicesLtiContext->getContextChoice($tool)) {
            $this->Redirection->goToDashboardOrView($choiceContext->choice_id, $tool);
        }
        
        //Make sure that the user is Staff or Admin
        if(!$this->Choices->ChoicesUsers->isLTIStaffOrAdmin($tool)) {
            throw new ForbiddenException(__('Not permitted to create Choice link.'));
        }
      
        if ($this->request->is('post')) {
            //Associate the Choice with the LTI context
            $data = [
                'lti_consumer_key' => $tool->consumer->getKey(),
                'lti_context_id' => $tool->context->getId(),
                'choice_id' => $this->request->getData()['choice'],
            ];

            //Hydrate the Choice
            $choiceContext = $this->Choices->ChoicesLtiContext->newEntity($data);

            //Save everything
            if($this->Choices->ChoicesLtiContext->save($choiceContext)) {
                //Add the choice to the session
                $this->request->getSession()->write('choiceId', $choiceContext->choice_id);
                
                //Redirect to the Choice
                $this->redirect(['controller' => 'choices', 'action' => 'dashboard']);
            }
            $this->Flash->error('The Choice could not be linked. Please try again', ['key' => 'link-choice-error']);
        }
        else {
            $this->redirect(['controller' => 'choices', 'action' => 'add']);
        }
    }

    /**
     * Reset method
     * Resets the editing and choosing settings, archives results, optionally unpublishes options
     *
     * @return \Cake\Http\Response|null
     * @throws \Cake\Http\Exception\ForbiddenException If user is not an Admin
     * @throws \Cake\Datasource\Exception\InternalErrorException When save fails
     */
    public function reset()
    {
        //Make sure the user is an admin for this Choice
        $choiceId = $this->SessionData->getChoiceId();
        $currentUserId = $this->Authentication->getIdentity()?->get('id');
        $tool = $this->SessionData->getLtiTool();
        $isAdmin = $this->Choices->ChoicesUsers->isAdmin($choiceId, $currentUserId, $tool);
        if(empty($isAdmin)) {
            throw new ForbiddenException(__('Not permitted to reset the editing settings for this Choice.'));
        }
    
        //Get the Choice
        $choice = $this->Choices->get($choiceId);
        
        if($this->request->is('post')) {
            $this->viewBuilder()->layout('ajax');   //Use ajax layout
            
            //Get the boolean values from the posted data
            //$unpublishOptions = filter_var($this->request->getData()['unpublish'], FILTER_VALIDATE_BOOLEAN);
            $unpublishOptions = false;
            $keepEditingSettings = filter_var($this->request->getData()['editing'], FILTER_VALIDATE_BOOLEAN);
            $keepChoosingSettings = filter_var($this->request->getData()['choosing'], FILTER_VALIDATE_BOOLEAN);
            $keepRules = filter_var($this->request->getData()['rules'], FILTER_VALIDATE_BOOLEAN);
            
            //Archive the editing instance
            $editingInstancesToSave = $this->Choices->EditingInstances->reset($choiceId, $keepEditingSettings);
            if(!empty($editingInstancesToSave)) {
                $choice['editing_instances'] = $editingInstancesToSave;
            }
            
            //Archive the choosing instance and associated results
            $choosingInstancesToSave = $this->Choices->ChoosingInstances->reset($choiceId, $keepChoosingSettings, $keepRules);
            if(!empty($choosingInstancesToSave)) {
                $choice['choosing_instances'] = $choosingInstancesToSave;
            }
            
            if($unpublishOptions) {
                //Unpublish all of the options
                //TODO: unpublishOptions method is untested
                $optionsToSave = $this->Choices->ChoicesOptions->unpublishOptions($choiceId);
                if(!empty($optionsToSave)) {
                    $choice['choices_options'] = $choosingInstancesToSave;
                }
            }
            
            if(!empty($editingInstancesToSave)) {
                $choice['editing_instances'] = $editingInstancesToSave;
            }
            
            //pr($choice); exit;
            //Save the archived/reset instances and unpublished options
            if ($this->Choices->save($choice)) {
                $this->set('response', 'Choice reset');
            } 
            else {
                throw new InternalErrorException(__('Problem with resetting Choice'));
            }
        }
        else {
            $sections = $this->Choices->getDashboardSectionsForUser($choiceId, $this->Authentication->getIdentity()?->get('id'));

            $this->set(compact('choice', 'sections'));
        }
    }
}
