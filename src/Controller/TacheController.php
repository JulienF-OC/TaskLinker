<?php

namespace App\Controller;

use App\Entity\Statut;
use App\Entity\Tache;
use App\Form\TacheType;
use App\Repository\ProjetRepository;
use App\Repository\TacheRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TacheController extends AbstractController
{
    #[Route('/projet/{id}/tache/nouvelle', name: 'app_tache_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function new(
        int $id,
        Request $request,
        ProjetRepository $projetRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $projet = $projetRepository->find($id);
        if (!$projet || $projet->isArchive()) {
            throw $this->createNotFoundException('Projet introuvable.');
        }

        $tache = new Tache();
        $tache->setProjet($projet);
        // Le statut est maintenant une entité Doctrine, pas une chaîne de texte.
        $statutInitial = $entityManager->getRepository(Statut::class)->findOneBy(['nom' => 'To Do']);
        if (!$statutInitial) {
            throw new \LogicException('Statut To Do introuvable : exécutez la migration des statuts.');
        }
        $tache->setStatut($statutInitial);

        $form = $this->createForm(TacheType::class, $tache, ['projet' => $projet]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($tache);
            $entityManager->flush();

            return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId()]);
        }

        return $this->render('tache/new.html.twig', [
            'projet' => $projet,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/tache/{id}/modifier', name: 'app_tache_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        int $id,
        Request $request,
        TacheRepository $tacheRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tache = $tacheRepository->find($id);

        if (!$tache) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $projet = $tache->getProjet();
        if (!$projet || $projet->isArchive()) {
            throw $this->createNotFoundException('Projet introuvable ou archivé.');
        }

        $form = $this->createForm(TacheType::class, $tache, ['projet' => $projet]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // La tâche existe déjà : Doctrine suit ses modifications.
            $entityManager->flush();

            return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId()]);
        }

        return $this->render('tache/edit.html.twig', [
            'tache' => $tache,
            'projet' => $projet,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/tache/{id}/supprimer', name: 'app_tache_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        int $id,
        Request $request,
        TacheRepository $tacheRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tache = $tacheRepository->find($id);

        if (!$tache) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $projet = $tache->getProjet();
        if (!$projet || $projet->isArchive()) {
            throw $this->createNotFoundException('Projet introuvable ou archivé.');
        }

        // Le formulaire de suppression envoie un jeton CSRF propre à cette tâche.
        if (!$this->isCsrfTokenValid('delete_tache_' . $tache->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        $entityManager->remove($tache);
        $entityManager->flush();

        $this->addFlash('success', 'La tâche a bien été supprimée.');

        return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId()]);
    }
}
