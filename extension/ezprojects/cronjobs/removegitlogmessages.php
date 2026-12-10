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
                 'ClassFilterArray' => array( 'git_log_message' ),
);

$gitLogMessageNodes = eZContentObjectTreeNode::subTreeByNodeID( $params, 2 );

if ( count( $gitLogMessageNodes ) == 0 )
{
    if ( !$isQuiet )
    {
        $cli->error( 'Unable to find Git node with repository URL ' . $repositoryURL );
    }
}
elseif ( count( $gitLogMessageNodes ) > 1 )
{
     if ( !$isQuiet )
     {
        $cli->error( 'Found more than one Git node with repository URL ' . $repositoryURL );
     }
}

foreach ( $gitLogMessageNodes as $node )
{
    if ( $node instanceof eZContentObjectTreeNode )
    {
        // Remove the node
        $node->removeThis();
        eZContentCacheManager::clearContentCache( $node->attribute( 'contentobject_id' ) );

        echo "Node $nodeID @ " . $node->attribute( 'name' ) . " removed successfully.";
    }
    else
    {
        echo "Node $nodeID not found!!\n\n";
    }
}

echo "\n";

?>