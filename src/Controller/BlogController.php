<?php

namespace App\Controller;

use App\Form\ArticleType;
use App\Form\CategoryType;
use App\Entity\Article;
use App\Entity\Category;
use App\Entity\PropertySearch;
use App\Entity\CategorySearch;
use App\Form\CategorySearchType;
use App\Form\PropertySearchType;
use App\Entity\PriceSearch;
use App\Form\PriceSearchType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Method;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;


class BlogController extends AbstractController
{
    /**
     * @Route("/", name="app_home")
     */
    public function home()
    {
        return $this->render('blog/index.html.twig');
    }

    /**
     * @Route("/blog", name="article_list")
     */
    public function acceuil(Request $request)
    {
        $propertysearch = new PropertySearch();
        $form = $this->createForm(PropertySearchType::class, $propertysearch);
        $form->handleRequest($request);
        
        $articles = [];

        if ($form->isSubmitted() && $form->isValid()) {
            $nom = $propertysearch->getNom();
            if ($nom != "") {
                $articles = $this->getDoctrine()->getRepository(Article::class)->findBy(['nom' => $nom]);
            } else {
                $articles = $this->getDoctrine()->getRepository(Article::class)->findAll();
            }
        }

        return $this->render('blog/acceuil.html.twig', [
            'form' => $form->createView(),
            'articles' => $articles
        ]);
    }
    /**
    * @Route("/blog/articlesParCategorie", name="article_par_cat")
    * Method({"GET", "POST"})
    */
    public function articlesParCategorie(Request $request)
{
    $categorySearch = new CategorySearch();
    $form = $this->createForm(CategorySearchType::class, $categorySearch);
    $form->handleRequest($request);
    $articles = [];

    if ($form->isSubmitted() && $form->isValid()) {
        $category = $categorySearch->getCategory();
        if ($category) {
            // On récupère les articles associés à la catégorie
            $articles = $category->getArticles();
        } else {
            // Si aucune catégorie n'est sélectionnée, on récupère tous les articles
            $articles = $this->getDoctrine()->getRepository(Article::class)->findAll();
        }
    }

    return $this->render('blog/articlesParCategorie.html.twig', [
        'form' => $form->createView(),
        'articles' => $articles
    ]);
}

    /**
    * @Route("/blog/articlesParPrix", name="article_par_prix")
    * Method({"GET"})
    */
    public function articlesParPrix(Request $request)
{
    $priceSearch = new PriceSearch();
    $form = $this->createForm(PriceSearchType::class, $priceSearch);
    $form->handleRequest($request);
    $articles = [];

    if ($form->isSubmitted() && $form->isValid()) {
        $minPrice = $priceSearch->getMinPrice();
        $maxPrice = $priceSearch->getMaxPrice();
        $articles = $this->getDoctrine()
            ->getRepository(Article::class)
            ->findByPriceRange($minPrice,$maxPrice);
    }

    return $this->render('blog/articlesParPrix.html.twig', [
        'form' => $form->createView(),
        'articles' => $articles
    ]);
}

    /**
     * @Route("/1", name="app_show")
     */
    public function show()
    {
        return $this->render('blog/show.html.twig');
    }

    /**
     * @Route("/save")
     */
    public function save()
    {
        $entityManager = $this->getDoctrine()->getManager();
        $article = new Article();
        $article->setNom('Article 3');
        $article->setPrix(3000);
        $entityManager->persist($article);
        $entityManager->flush();

        return new Response('Article enregistré avec id ' . $article->getId());
    }

    /**
     * @IsGranted("ROLE_EDITOR")
     * @Route("/blog/new", name="new_article")
     * @Method({"GET", "POST"})
     */
    public function new(Request $request)
    {
        $article = new Article();
        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $article = $form->getData();
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($article);
            $entityManager->flush();
            return $this->redirectToRoute('article_list');
        }

        return $this->render('blog/new.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @Route("/category/newCat", name="new_category")
     * @Method({"GET", "POST"})
     */
    public function newCategory(Request $request)
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category = $form->getData();
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($category);
            $entityManager->flush();
        }

        return $this->render('blog/newCategory.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @Route("/blog/{id}", name="article_show")
     */
    public function details($id)
    {
        $article = $this->getDoctrine()->getRepository(Article::class)->find($id);
        return $this->render('blog/details.html.twig', ['article' => $article]);
    }

    /**
     * @IsGranted("ROLE_EDITOR")
     * @Route("/blog/edit/{id}", name="edit_article")
     * @Method({"GET", "POST"})
     */
    public function edit(Request $request, $id)
    {
        $article = $this->getDoctrine()->getRepository(Article::class)->find($id);
        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->flush();
            return $this->redirectToRoute('article_list');
        }

        return $this->render('blog/edit.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @IsGranted("ROLE_EDITOR")
     * @Route("/blog/delete/{id}", name="delete_article")
     * @Method({"DELETE"})
     */
    public function delete(Request $request, $id)
    {
        $article = $this->getDoctrine()->getRepository(Article::class)->find($id);
        $entityManager = $this->getDoctrine()->getManager();
        $entityManager->remove($article);
        $entityManager->flush();

        return $this->redirectToRoute('article_list');
    }
    

}
