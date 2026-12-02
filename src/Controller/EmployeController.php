<?php

namespace App\Controller;

use App\Repository\EmployeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EmployeController extends AbstractController
{
    #[Route('/employes', name: 'app_employe_index', methods: ['GET'])]
    public function index(EmployeRepository $employeRepository): Response
    {
        return $this->render('employe/index.html.twig', [
            'employes' => $employeRepository->findBy([], ['nom' => 'ASC', 'prenom' => 'ASC']),
        ]);
    }

    #[Route('/employes/{id}/supprimer', name: 'app_employe_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        EmployeRepository $employeRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $employe = $employeRepository->find($id);

        if ($employe === null) {
            throw $this->createNotFoundException('Employé introuvable.');
        }

        if (!$this->isCsrfTokenValid('delete_employe_' . $employe->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        // Les tâches restent en base ; elles ne sont simplement plus assignées.
        foreach ($employe->getTaches()->toArray() as $tache) {
            $tache->setEmploye(null);
        }

        // Retirer l'employé de chaque projet via les méthodes de relation.
        foreach ($employe->getProjets()->toArray() as $projet) {
            $employe->removeProjet($projet);
        }

        $entityManager->remove($employe);
        $entityManager->flush();

        $this->addFlash('success', 'Employé supprimé. Ses projets et tâches ont été conservés.');

        return $this->redirectToRoute('app_employe_index');
    }
}
