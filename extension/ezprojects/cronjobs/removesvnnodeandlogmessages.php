<?php

if ( !$isQuiet )
{
    $cli->output( "Processing pending SVN as Git log imports" );
}

$db = eZDB::instance();
$URLToNodeIDMap = array();
$rows = array();

// $rows = $db->arrayQuery( "SELECT * FROM ezpending_actions WHERE action='import_svn_log'" );

// Fetch all project repository URLs
// fetch related Subversion node, by using url filter
$params = array( 'Limitation' => array(),
                 'ClassFilterType' => 'include',
                 'ClassFilterArray' => array( 'subversion' ),
);

$gitLogMessageNodes = eZContentObjectTreeNode::subTreeByNodeID( $params, 28821 );

if ( count( $gitLogMessageNodes ) == 0 )
{
    if ( !$isQuiet )
    {
        $cli->error( 'Unable to find svn node with repository URL ' . $repositoryURL );
    }
}
elseif ( count( $gitLogMessageNodes ) > 1 )
{
     if ( !$isQuiet )
     {
        $cli->error( 'Found more than one svn node with repository URL ' . $repositoryURL );
     }
}

foreach ( $gitLogMessageNodes as $node )
{
    if ( $node instanceof eZContentObjectTreeNode )
    {
        $nodeID = $node->attribute( 'node_id' );
        echo "\nSvn Node $nodeID @ " . $node->attribute( 'url_alias' ) . " removed successfully.\n";
        // Remove the node
        $node->removeThis();
        eZContentCacheManager::clearContentCache( $node->attribute( 'contentobject_id' ) );

    }
    else
    {
        echo "\nSvn Node $nodeID not found!!\n\n";
    }
}

echo "\n";

?>