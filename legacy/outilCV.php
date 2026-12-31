<?php
    class elementCV{
        public $titre;
        public $date;
        public $dateFull;
        public $lieu;
        public $description;
        public $descriptionListe;
        public $details;


        public function __construct($titre,$date,$lieu,$description,$descriptionListe,$details,$dateFull=null){
            $this->titre=$titre;
            $this->date=$date;
            $this->dateFull=$dateFull;
            $this->lieu=$lieu;
            $this->description=$description;
            $this->descriptionListe=$descriptionListe;
            $this->details=$details;
        }
     }

    class categorieCV{
        public $liste;
        public $titreCat;
        public $typeAffichage;
        public $pdfBreak;
        public $categorie;
        public $date;
        public $afficherDetails;

        public function __construct($categorie,$liste, $titreCat,$typeAffichage,$pdfBreak,$date=null,$afficherDetails=true){
            $this->liste=$liste;
            $this->titreCat=$titreCat;
            $this->typeAffichage=$typeAffichage;
            $this->pdfBreak=$pdfBreak;
            $this->categorie=$categorie;
            $this->date=$date;
            $this->afficherDetails=$afficherDetails;

        }

        public function __toString() {
            return "categorie CV:\n".$this->titreCat;
    }

     }

    function affichage($cat,$pays,$pdf=0){
//    function affichage($tableau,$titre,$pays,$type,$break=0,$pdf=0){
        switch($cat->typeAffichage){
            case 1:
//echo "type 1";
                if($pdf){
                    affichageType1Pdf($cat,$pays);
                    if($cat->pdfBreak==1)
                        echo '<div style="PAGE-BREAK-AFTER: always"></div>';

                }else{
                    affichageType1($cat,$pays);
                }

                break;
            case 2:
//echo "type 2";
                affichageType2($cat);
                break;
            case 3:
//no SEEM TO USE ANYMORE
//echo "type 3";
                 affichageType3($cat);
                 break;
            case 4:
//echo "type 4";
                if($pdf){
                    affichageType1Pdf($cat,$pays);
                }else{
                    affichageType1($cat,$pays);
                }
                 break;
            case 5:
//echo "type 5";
                 affichageType4($cat);
                 break;
            case 6:
//echo "type 6";
                affichageType6($cat);
                break;
            case 7:
//echo "type 7";
                echo "<h2 class=\"titreCat\">".$cat->titreCat."</h2>\n";
                foreach ($cat->liste as $sousCat){
                    if($pdf){
                        affichageType7Pdf($sousCat,$pays);
                        if($sousCat->pdfBreak==1)
                            echo '<div style="PAGE-BREAK-AFTER: always"></div>';
                    }else{
                        affichageType7($sousCat,$pays);
                    }
                }
                if($cat->pdfBreak==1)
                    echo '<div style="PAGE-BREAK-AFTER: always"></div>';

                break;
            default:
                 break;
        }
    }
    function affichagePDF ($cat,$pays){
//    function affichagePDF ($tableau,$titre,$pays,$type,$break){
//            affichagePDF($cat[0],$cat[1],$pays,$cat[2],$cat[3]);

        if(2== $cat->pdfBreak){
            echo '<div style="PAGE-BREAK-AFTER: always"></div>';
        }elseif($cat->pdfBreak==1)
            echo "<nobreak>\n";

         affichage($cat,$pays,1);
         if($cat->pdfBreak==1)
            echo "</nobreak>\n";
    }

    //emploi chrono
    function affichageType1($cat,$pays){
         echo "<h2 class=\"titreCat\">".$cat->titreCat."</h2>\n";
         echo "<ul>\n";

        foreach ($cat->liste as $i) {
            echo "<li>\n";

            echo '<div class="titre">'.$i->titre.": </div>\n";
            if($i->date != NULL)
                echo '<div class="date">'.$i->date."</div>\n";

            if ($i->lieu != NULL)
                echo '<div class="lieu">'.$i->lieu."</div>\n";


                if($i->description != NULL){
                    echo '<div class="description">'.$i->description."\n";
                    echo '<ul>';
                    foreach ( $i->descriptionListe as $j) {
                        echo " <li class='listeCV'>".$j."</li>\n";
                    }
                    echo"</ul></div>\n";
                }

                if (( $i->details != NULL ) && ($cat->afficherDetails )){
                    echo '<div class="details">'.$i->details ."</div>\n";
                }

                if (($i->description == NULL) && (( $i->details == NULL )|| !($cat->afficherDetails )))
                    echo '<div class="clear"></div>';


            echo "</li>\n";

        }
         echo "</ul>\n";
    }

    //emploi chrono
    function affichageType1PDF($cat,$pays){
         echo "<h2 class=\"titreCat\">".$cat->titreCat."</h2>\n";
         echo "<ul>\n";


        foreach ($cat->liste as $i) {
            echo "<li class=\"".$cat->categorie."\">\n";

            echo '<div><span class="titre">'.$i->titre."</span>\n";
            if ($i->lieu != NULL)
                echo '<span class="lieu">'.$i->lieu."</span>\n";
            echo "</div>";

            if(isset($_GET['chronoFull']) && $i->dateFull !=null )
                echo '<div class="date2">'.$i->dateFull."</div>\n";
            elseif($i->date != NULL)
                echo '<div class="date">'.$i->date."</div>\n";

            if($i->description != NULL){
                echo '<div class="description"><div>'.$i->description."</div>\n";
                echo '<ul>';
                foreach ( $i->descriptionListe as $j) {
                    echo " <li class='listeCV'><div>".$j."</div></li>\n";
                }
                echo"</ul></div>\n";
            }

            if (( $i->details != NULL ) && ($cat->afficherDetails ))
                echo '<div class="details">'.$i->details."</div>\n";

            echo "</li>\n";

        }
         echo "</ul>\n";
    }

    function affichageType2($cat){
        echo "\n";
        echo "<h2 class=\"titreCat\" >".$cat->titreCat."</h2>\n";
        echo "<ul class=\"ulListe\">\n";
        foreach ($cat->liste as $i) {
            echo "<li>\n";

            if( $i->titre != NULL )
                echo '<span class="titre2">'.$i->titre."</span>\n";

            if( $i->details != NULL )
                echo '<span class="detail2">'.$i->details."</span>\n";
                echo "</li>\n";

            }
         echo "</ul>\n";
    }

    function affichageType6($cat){
        echo "\n";
        echo "<h2 class=\"titreCat\" >".$cat->titreCat."</h2>\n";
        $i=0;
        echo "<ul><li><div><table>";
        foreach ($cat->liste as $element) {
            if($i==0){
                echo "<tr>";
                echo "<td class='left'>";
            }else{
                echo "<td class='right'>";
            }

            if( $element->titre != NULL )
                echo '<span class="titre2">'.$element->titre."</span>\n";

            if( $element->details != NULL )
                echo '<span class="detail2">'.$element->details."</span>\n";

            if($i==0){
                echo "</td>";
            }else{
                echo "</td>";
                echo "</tr>";
            }
            $i=($i+1)%2;
        }
        echo "</table></div></li></ul>";
    }

//to check
//NOT USE ???
function affichageType3($cat){
    echo "\n";
     echo "<h2 class=\"titreCat\" >".$cat->titreCat."</h2>\n";

    for($i=0;$i<2;$i++){
        $k=0;
         echo "<ul class=Machine>\n";
         echo '<li class="titre2">'.$cat->liste[$i]->titre.":</li>\n";

         echo "<li>\n<table>\n";

         foreach ($cat->liste[$i]->details as $j) {

            if($k==0){
                 echo "<tr>\n<td>".$j."</td>\n";
            }elseif($k==1){
                 echo "<td>".$j."</td>\n";
            }else{
                 echo "<td>".$j."</td>\n</tr>\n";
            }

            $k=($k+1)%3;
        }

         if($k!=0){
         echo "</tr>\n";
         }

         echo "</table>\n</li></ul>";
    }

     echo "<ul class=\"".$tableau[2]->titre."A\">\n";
     echo '<li class="titre2">'.$tableau[2]->titre.":</li>\n";
     echo '<li>\n<ul>';
     foreach ($tableau[2]->details as $j) {

echo '<li class="colonne">'.$j."</li>\n";
     }
    echo "</ul>\n</li>";
     echo "</ul>\n";
}




//tore write
function affichageType4($cat){
    echo "\n";
     echo "<h2 class=\"sousTitreCat\" >".$cat->titreCat."</h2>\n";

    $indiceheure=0;

     foreach ($cat->liste as $i) {
$k=0;
//if(2== $indiceheure){
//     echo '<div style="PAGE-BREAK-AFTER: always"></div>';
//}

//if($indiceheure==1)
////     echo "<nobreak>\n";
echo "<ul>\n";
echo '<li class="titre2 '.$cat->categorie.'">'.$i->titre."</li>\n";
echo "<li>\n<table class='tableHdv'>\n";

foreach ($i->details as $j) {
     if($k==0)
        echo "<tr>\n";

     echo '<td class="Machine">'.$j[0].'</td><td class="hour">'.$j[1]."</td>\n";

     if ($k==2)
        echo "</tr>\n";

     $k=($k+1)%3;
 }

if($k!=0){
     echo "</tr>\n";
}

echo "</table>\n</li>\n</ul>";
////         if($indiceheure==1)
////    echo "</nobreak>\n";
$indiceheure++;
     }

    if($cat->pdfBreak==1)
        echo '<div style="PAGE-BREAK-AFTER: always"></div>';

}


    function affichageType7($cat,$pays){
         echo "<h3 class=\"sousTitreCat\">".$cat->titreCat."</h3>\n";
//         echo '<span class="dateCat">'.$cat->date."</span>\n";

         echo "<ul>\n";

        foreach ($cat->liste as $i) {

            echo "<li>\n";

            echo '<div class="titre">'.$i->titre.": </div>\n";

            if($i->date != NULL)
                echo '<div class="date">'.$i->date."</div>\n";

            if ($i->lieu != NULL)
                echo '<div class="lieu">'.$i->lieu."</div>\n";

            if($i->description != NULL){
                echo '<div class="description">'.$i->description."\n";
                echo '<ul>';
                foreach ( $i->descriptionListe as $j) {
                    echo " <li class='listeCV'>".$j."</li>\n";
                }
                echo"</ul></div>\n";
            }


            if( $i->details != NULL )
                echo '<div class="details">'.$i->details."</div>\n";

            if (($i->description == NULL) && ( $i->details == NULL ))
                echo '<div class="clear"></div>';

            echo "</li>\n";

        }
         echo "</ul>\n";
    }
    function affichageType7PDF($cat,$pays){

         echo "<h3 class=\"sousTitreCat\">".$cat->titreCat."</h3>\n";
//         echo '<div class="dateCat">'.$cat->date."</div>\n";
         echo "<ul class='emploi'>\n";

        foreach ($cat->liste as $i) {
            echo "<li class=\"".$cat->categorie."\">\n";
            echo '<div><span class="titre">'.$i->titre."</span>\n";


            if ($i->lieu != NULL)
                echo '<span class="lieu">'.$i->lieu."</span>\n";
            echo "</div>\n";


            if($i->date != NULL)
                echo '<div class="date">'.$i->date."</div>\n";

            if($i->description != NULL){
                echo '<div class="description"><div>'.$i->description."</div>\n";
                echo '<ul>';
                foreach ( $i->descriptionListe as $j) {
                    echo " <li class='listeCV'><div>".$j."</div></li>\n";
                }
                echo"</ul></div>\n";
            }

            if ($i->details != NULL )
                echo '<div class="details">'.$i->details."</div>\n";

            echo "</li>";

        }
         echo "</ul>\n";

    }

function sessionInit(){
     if(!isset($_SESSION['location'])){
$_SESSION['location']=1;
     }

     if(!isset($_SESSION['lang'])){
$_SESSION['lang']=2;
     }

}






    function affichageLatex($cat,$pays){
        switch($cat->typeAffichage){
            case 1:
            case 4:

                echo "\begin{section}{ ".$cat->titreCat." }\n";

                foreach ( $cat->liste as $i) {

                    if($i->descriptionListe !=NULL){

                        echo "\\begin{work}{".$i->titre."}{".$i->lieu."}{".$i->date."}{}{".$i->description."}{".$i->details."}\n";
                        foreach ( $i->descriptionListe as $j) {
                            echo "\\item{".$j."}\n";
                        }

                        echo "\\end{work}\n";
                    }else{
                        echo "\\begin{work2}{".$i->titre."}{".$i->lieu."}{".$i->date."}{}{".$i->description."}{".$i->details."}\n";
                        echo "\\end{work2}\n";
                    }

                }
                echo "\\end{section}\n\n";

                break;
            case 2:
                echo "\\sectiontable{ ".$cat->titreCat." }{\n";
                foreach ($cat->liste as $i) {
                        echo "\\entry {".$i->titre."}{".$i->details."}\n";
                    }
                echo "}\n\n";
                break;

            case 5:
                echo "\begin{section}{ ".$cat->titreCat." }\n";

                $j=0;
                foreach ($cat->liste as $i) {
                    echo "\\textbf{ ".$i->titre." }\\newline\n";
                    echo "\begin{tabular}{@{}L{3.0cm} R{0.8cm} @{\hspace{1cm}}L{3.0cm} R{0.8cm} @{\hspace{1cm}}L{3.0cm} R{0.8cm}@{}}\n";

                    foreach ($i->details as $k) {

                        echo($k[0]."&".$k[1]);
                        if( $j<2){
                            $j++;
                            echo "&";
                        }else{
                            $j=0;
                            echo "\\tabularnewline\n";
                        }
                    }
                    if( $j==1){
                        echo "\\tabularnewline\n";
                    }
                    echo "\\end{tabular}\n\n";

                }
                echo "\\end{section}\n\n";
                break;

            case 6:
                echo "\\myList{ ".$cat->titreCat." }{\n";
                $j=0;
                foreach ($cat->liste as $i) {
                    echo "\\textbf{".$i->titre."} ".$i->details;
                    if( $j==0){
                        $j=1;
                        echo "&";
                    }else{
                        $j=0;
                        echo "\\tabularnewline\n";
                    }
                }
                if( $j==1){
                    echo "\\tabularnewline\n";
                }
                echo "}\n\n";



            default:
                 break;
        }
    }













?>
