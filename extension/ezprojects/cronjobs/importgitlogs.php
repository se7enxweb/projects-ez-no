<?php

// Node IDs of nodes to process, if empty, all nodes are processed. 
$parentNodes = array();
/*
$parentNodes[] = 28821; // org/ezproject2010
$parentNodes[] = 28829; // org/community
$parentNodes[] = 61825; // org/se7enxweb
$parentNodes[] = 69390; // org/mugo.ca
$parentNodes[] = 28826; // org/ezpublishlegacyprojects
$parentNodes[] = 28825; // org/ezpublishlegacy
$parentNodes[] = 28827; // org/ezecosystem

$parentNodes[] = 61825; // org/se7enxweb
$parentNodes[] = 69390; // org/mugo.ca
$parentNodes[] = 28829; // org/community
*/
$parentNodes[] = 61825; // org/se7enxweb
$parentNodes[] = 69390; // org/mugo.ca
$parentNodes[] = 28829; // org/community

$limit = 45;

$clean = false;
$update = true;
$git = false; // Controls git operation output visibility
$level = 2; // 0 = quiet, 1 = errors only, 2 = warnings, 3 = info, 4 = debug

if ( !$isQuiet )
{
    $cli->output( "Processing pending Git as Git log message node imported content. Trust us." );
    $cli->output( "Processing " . count($parentNodes) . " parent node locations." );
}

$db = eZDB::instance();
$URLToNodeIDMap = array();
$rows = array();

// Initialize params for git node search
$params = array( 'Limitation' => array(),
                'ClassFilterType' => 'include',
                'ClassFilterArray' => array( 'git' )
);
/*
,
                'AttributeFilter' => [ 'or', ['git/ghid', '=', '77719847'],
                              ['git/repository', '=', 'https://github.com/ezecosystem/apidoc.ez.no'],
                            ],
*/

// Collect git nodes from all parent locations
$gitNodes = array();
foreach ($parentNodes as $parentNodeID) {
    if ( !$isQuiet )
    {
        $cli->output( "\nSearching for git repositories in node ID: " . $parentNodeID );
    }
    
    $nodesInParent = eZContentObjectTreeNode::subTreeByNodeID( $params, $parentNodeID );
    
    if ( !$isQuiet )
    {
        $cli->output( "Found " . count($nodesInParent) . " repositories in this location." );
    }
    
    $gitNodes = array_merge($gitNodes, $nodesInParent);
}

// Remove any duplicate nodes that might exist in multiple parent locations
$gitNodes = array_unique($gitNodes, SORT_REGULAR);

if ( !$isQuiet )
{
    $cli->output( "\nTotal repositories found across all locations: " . count($gitNodes) );
    
    if (count($gitNodes) > 0) {
        $cli->output( "\nStarting processing...\n" );
    } else {
        $cli->error( 'No git repositories found in any of the specified parent nodes.' );
        exit(1);
    }
}

foreach ( $gitNodes as $key => $row )
{
    if ( !$isQuiet )
    {
        $cli->output( "\n=== Project Processing Status ===");
        $cli->output( "[" . ($key + 1) . " of " . count($gitNodes) ."] Node: https://projects.exponential.earth/" . $row->attribute('url_alias') );
    }
    
    try {
        if (!$isQuiet) {
            $cli->output("Checking node attributes...");
        }
        
        $revision = false;
        $node = $row;

        // Validate node has required attributes
        if (!$node->hasAttribute('data_map')) {
            if (!$isQuiet) {
                $cli->error(" - Failed: Node missing data_map attribute");
            }
            continue;
        }

    $nodeDM = $row->attribute('data_map');
    
    // Validate repository attribute exists
    if (!isset($nodeDM['repository'])) {
        if (!$isQuiet) {
            $cli->error(" - Failed: Node missing 'repository' attribute");
        }
        continue;
    }
    
    if (!isset($nodeDM['branch'])) {
        if (!$isQuiet) {
            $cli->warning(" - Warning: Node missing 'branch' attribute, will use default");
        }
    }

    if ( $nodeDM['repository']->attribute('has_content') )
        $nodeRepositoryAttribute = $nodeDM['repository'];
    else
        $nodeRepositoryAttribute = $node->attribute('parent')->attribute('object')->attribute('data_map')['external_url'];
    $nodeRepositoryBranchAttribute = $nodeDM['branch'];
    
    if (!$isQuiet) {
        $cli->output(" - Checking repository URL...");
    }
    
    $nodeRepositoryAttributeContent = $nodeRepositoryAttribute->attribute( 'content' );
    $nodeRepositoryBranchAttributeContent = isset($nodeRepositoryBranchAttribute) ? $nodeRepositoryBranchAttribute->attribute( 'content' ) : '';
    
    if (empty($nodeRepositoryAttributeContent)) {
        if (!$isQuiet) {
            $cli->error(" - Failed: Empty repository URL");
        }
        continue;
    }
    
    $repositoryURL = $nodeRepositoryAttributeContent;
    $repositoryBranch = trim($nodeRepositoryBranchAttributeContent);
    
    // Default to master for empty or invalid branch names
    if (empty($nodeRepositoryBranchAttributeContent)) {
        $repositoryBranch = 'master';
    }

    $NodeID = $row->attribute('node_id');
    $nodeURL = $row->attribute('url_alias');

    // $ObjectID = $row->attribute('contentobject_id');
    // $EditVersion = $row->attribute('contentobject_version');
    // $version = $object->version( $EditVersion );
    // $version->removeAssignment( $nodeID );

    if ( $repositoryURL == null ) {
        if (!$isQuiet) {
            $cli->error(" - Failed: Repository URL is null");
        }
        continue;
    }

    if (!$isQuiet) {
        $cli->output(" - Processing repository URL: $repositoryURL");
    }

    $repositoryUri = str_replace( "https://github.com/", "", $repositoryURL );
    $repositoryPackageUriArray = explode( "/", $repositoryUri );
    
    if (count($repositoryPackageUriArray) < 2) {
        if (!$isQuiet) {
            $cli->error(" - Failed: Invalid repository URL format: $repositoryURL");
            $cli->error("   Expected format: https://github.com/vendor/repository");
        }
        continue;
    }
    
    $repositoryPackageVendorName = $repositoryPackageUriArray[0];

    $repositoryName = $repositoryPackageUriArray[1];
    $repositoryURLGit = $repositoryURL . ".git";

    if ( $repositoryName == null )
        continue;

    if ( !$isQuiet )
    {
         $cli->output( "Processing logs for branch, `$repositoryBranch` of $repositoryURL" );
    }

    if ( array_key_exists( $repositoryURL, $URLToNodeIDMap ) )
    {
        $gitNodeID = $URLToNodeIDMap[$repositoryURL];
    }
    else
    {
       $gitNodeID = $node->attribute( 'node_id' );
    }

    try
    {
        if ( !$isQuiet )
        {
            $cli->warning( "\n[" . ($key + 1) . " of " . count($gitNodes) ."] Project: https://projects.exponential.earth/" . $row->attribute('url_alias') );
            //$update/continue;
        }
        if (!$isQuiet && $level >= 3) {
            $cli->output("\n=== Starting Git Log Fetch ===");
        }
        $logs = git_log( $repositoryURL, $repositoryBranch, $nodeURL, $limit, $update, $cli, $git, $isQuiet, $key, $gitNodes );
        
        if (!$isQuiet) {
            $cli->output("=== Git Log Results ===");
            if (is_array($logs)) {
                $cli->output("Found " . count($logs) . " commit logs\n");
                try {
                    //foreach ($logs as $idx => $log) {
                        // var_dump($log); 
                        // $cli->output("\nCommit #" . ($idx + 1) . ":");
                        // if (!is_array($log)) {
                        //     // $cli->error("Invalid log entry format at index $idx");
                        //    // var_dump($log);
                        //     continue;
                        // }
                        /*
                        foreach (['id', 'author', 'committedAt', 'message'] as $field) {
                            if (isset($log->$field)) {
                                $cli->output("$field: " . $log->$field);
                            } else {
                                $cli->error("Missing $field in commit data");
                            }
                        }
                        $cli->output("---");
                        */
                        // Force output flush
                        flush();
                        ob_flush();
                    //}
                } catch (Exception $e) {
                    $cli->error("Error processing commit logs: " . $e->getMessage());
                    $cli->error("Log data structure:");
                    var_dump($logs);
                }
            } else {
                $cli->error("Invalid logs data structure:");
                var_dump($logs);
            }
        }

        if ( $logs === false )
        {
            if ( !$isQuiet )
            {
                $cli->warning( "Unable to fetch logs from $nodeURL - skipping to next repository" );
                //$update/continue;
            }
        }
    } catch (Exception $e) {
        if ( !$isQuiet )
        {
            $cli->warning( "Error processing repository $nodeURL: " . $e->getMessage() . " - continuing with next repository" );
        }
        continue;
    }

    foreach ( $logs as $log )
    {
        $attributes = array();

        foreach ( $log as $property => $value )
        {
            switch ( $property )
            {
                case 'id':
                {
                    $attributes['revision'] = $value;
                } break;

                case 'author':
                {
                    if ( trim( $value ) != '' )
                    {
                       $attributes['author'] = $value;
                        /*
                        $authorUser = eZUser::fetchByName( $value );
                        if ( $authorUser )
                        {
                            $attributes['author'] = $authorUser->attribute( 'contentobject_id' );
                        }
		                */
                    }
                } break;

                case 'message':
                {
                    $attributes['log'] = $value;
                } break;

                case 'committedAt':
                {
                    // sscanf( $value, '%u-%u-%uT%u:%u:%uZ', $year, $month, $day, $hour, $min, $sec );
                    // use gmmktime instead of mktime, because the time in svn log is UTC (GMT) time
                    // $timeStamp = gmmktime( $hour, $min, $sec, $month, $day, $year );
		            $attributes['date'] = $value;
                } break;
            }
        }

        $createParams = array(
            'attributes' => $attributes,
            'parent_node_id' => $gitNodeID,
            'creator_id' => 14,
            'class_identifier' => 'git_log_message',
        );

        if ( array_key_exists( 'author', $attributes ) )
        {
 	        // Pending / During iteration, Fetch project repository 
            // latest HEAD commit Hash / ID (aka git id / like svn id)
            $gitLogMessagesLatestVersionParams = array( 'Limit' => 1,
                'SortBy' => array( 'published', false ),
                'ClassFilterType' => 'include',
                'ClassFilterArray' => array( 'git_log_message' ),
		        'AttributeFilter' => array( array( 'git_log_message/revision', '=', $attributes['revision'] ) )
            );
            $gitLogMessagesLatest = eZContentObjectTreeNode::subTreeByNodeID( $gitLogMessagesLatestVersionParams, $node->attribute('node_id') );

            if ( count( $gitLogMessagesLatest ) == 1 )
            {
                if ( $cli )
                {
                    $cli->output( 'Skipping already published revision: ' . $attributes['revision'] );
                }
            }
            elseif ( count( $gitLogMessagesLatest ) == 0 )
            {
                $classID = 38; // git_log_message
                $adminUserID = 14;
                $sectionID = 1;
                $parentNodeID = $gitNodeID;
                $class = eZContentClass::fetch($classID);
                if (!$class) {
                    $cli->error("Content class ID $classID not found.");
                    continue;
                }

                $contentObject = $class->instantiate($adminUserID, $sectionID );
                $contentObject->store();

                $nodeAssignment = eZNodeAssignment::create([
                    'contentobject_id' => $contentObject->attribute('id'),
                    'contentobject_version' => 1,
                    'parent_node' => $parentNodeID,
                    'is_main' => 1
                ]);
                $nodeAssignment->store();

                $version = $contentObject->currentVersion();
                $dataMap = $version->attribute('data_map');

                $dataMap['revision']->fromString( mb_convert_encoding($attributes['revision'], 'UTF-8', 'auto'));
                $dataMap['author']->fromString( mb_convert_encoding($attributes['author'], 'UTF-8', 'auto'));
                $dataMap['log']->fromString( mb_convert_encoding($attributes['log'], 'UTF-8', 'auto'));
                $dataMap['date']->fromString( mb_convert_encoding($attributes['date'], 'UTF-8', 'auto'));

                foreach ($dataMap as $attribute) {
                    $attribute->store();
                }

                $objectResponse = eZOperationHandler::execute('content', 'publish', ['object_id' => $contentObject->attribute('id'), 'version' => $version->attribute('version')]);

                //$object = eZContentFunctions::createAndPublishObject( $createParams );
                $object = eZContentObject::fetch( $contentObject->attribute('id') );
                //// var_dump( $object->attribute('name') );

                if ( count( $objectResponse ) > 0 && !$isQuiet )
                {
                    if( $level >= 3 )
                    $cli->output( 'Project: https://projects.exponential.earth/' . $object->attribute('main_node')->attribute('parent')->attribute('url_alias') );
                    $cli->error( 'Published object ID: ' . $contentObject->attribute('id') . ' ' . $contentObject->attribute('name') );
                }
            }
            else
            {
                if ( $cli )
                {
                    $cli->output( 'Skipping already published revision: ' . $attributes['revision'] );
                }
            }
        }
        else
        {
            if ( $cli )
            {
                $cli->output( 'Skipping already published revision: ' . $attributes['revision'] );
            }
        }

        // Cleanup repository after processing to save disk space
        if( $clean ) {
            if ( !$isQuiet && $cli) {
                $cli->output("Scheduling repository cleanup in background...");
            }
            // Run cleanup in background with nohup to allow it to continue even if parent process ends
            exec("nohup rm -rf " . escapeshellarg($checkoutRepositoryDirectoryFullPath) . " > /dev/null 2>&1 &");
        }
    }

        if ( !$isQuiet && $level >= 3 )
        {
                $cli->output( "Finished processing git repository: $repositoryURL" );
            $cli->output( "Processed : https://projects.exponential.earth/" . $row->attribute('url_alias') );
        }
    }
    catch (Exception $e) {
        if ( !$isQuiet )
        {
            $cli->warning( "Error processing repository " . $row->attribute('url_alias') . ": " . $e->getMessage() . " - continuing with next repository" );
        }
        continue;
    }
}

function getDefaultBranch($repoPath, $cli = null)
{
    // Try to get the default branch name from the remote
    $output = [];
    exec("cd $repoPath && git symbolic-ref refs/remotes/origin/HEAD 2>/dev/null", $output, $returnCode);
    
    if ($returnCode === 0 && !empty($output[0])) {
        // Extract branch name from refs/remotes/origin/HEAD
        return basename($output[0]);
    }
    
    // Try common branch names in order of likelihood
    $commonBranches = ['main', 'master'];
    foreach ($commonBranches as $branch) {
        $output = [];
        exec("cd $repoPath && git rev-parse --verify $branch 2>/dev/null", $output, $returnCode);
        if ($returnCode === 0) {
            return $branch;
        }
    }
    
    // If all else fails, return master as fallback
    return 'master';
}

function git_log( $repositoryURL = '', $branch = 'main', $nodeURL = '', $limit = 10, $update = false, $cli = null, $git = false, $isQuiet = false, $currentIndex = 0, $nodes = array())
{
    // Remove any existing output buffering
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $ret = false;
    $repositoryPackageUri = str_replace( "https://github.com/", "", $repositoryURL );
    $repositoryPackageUriArray = explode( "/", $repositoryPackageUri );
    
    if (count($repositoryPackageUriArray) < 2) {
        if (!$isQuiet && $cli) {
            $cli->error("Invalid repository URL format: $repositoryURL");
        }
        return false;
    }
    
    $repositoryPackageVendorName = $repositoryPackageUriArray[0];
    $repositoryName = $repositoryPackageUriArray[1];
    $checkoutDirectoryRootPath = "./var/site/storage/checkout/";
    $checkoutDirectoryRootPathFullRoot = $checkoutDirectoryRootPath . $repositoryPackageVendorName;
    $repositoryFullPath = $checkoutDirectoryRootPathFullRoot . "/" . $repositoryName;
    $checkoutRepositoryDirectoryFullPath = realpath( $repositoryFullPath );

    // Processing message is now handled in a single line above

    /*
    echo $repositoryPackageVendorName;
    echo "\n\n############\n\n";
    echo $repositoryName;
    echo "\n\n############\n\n";
    */
    // Test if directory exists already checked out / cloned
    //// echo $checkoutRepositoryDirectoryFullPath . "\n";
    $checkoutExists = file_exists( $checkoutRepositoryDirectoryFullPath );
    
    if( $checkoutExists == true && $update == false )
    {
        if (!$isQuiet && $cli) {
            $cli->output("Repository already exists locally, skipping clone: $checkoutRepositoryDirectoryFullPath");
        }
        return false;
    }

    if (!$isQuiet && $cli) {
        $cli->output("Repository path: $repositoryFullPath");
    }
    
    if (!mkdir($checkoutDirectoryRootPathFullRoot, 0775, true) && !is_dir($checkoutDirectoryRootPathFullRoot)) {
        if (!$isQuiet && $cli) {
            $cli->error("Failed to create directory: $checkoutDirectoryRootPathFullRoot");
        }
        return false;
    }

    if( $checkoutExists == true )
    {
        // Required to work with git checkout
        system("git config --global --add safe.directory $checkoutRepositoryDirectoryFullPath 2>/dev/null");

        if (!$isQuiet && $cli) {
            $cli->output(sprintf("Processing git repository : %s", 
                $repositoryURL ));
            $cli->output(sprintf("[Branch: %s] [Node: %s] in %s", 
                $branch,
                $nodeURL,
                basename($checkoutRepositoryDirectoryFullPath)
            ));
        }
            if (!$isQuiet && $cli && $git) {
                $cli->output("\n=== Git Repository Preparation ===");
            }

            $clean_output = [];
            $clean_result = 0;
            exec("cd $checkoutRepositoryDirectoryFullPath && git clean -fdx 2>&1", $clean_output, $clean_result);
            if (!$isQuiet && $cli && $git) {
                $cli->output("Git clean output:\n" . implode("\n", $clean_output));
                if ($clean_result !== 0) {
                    $cli->warning("Git clean failed with code: " . $clean_result);
                }
            }

            $fetch_output = [];
            $fetch_result = 0;
            exec("cd $checkoutRepositoryDirectoryFullPath && git fetch origin 2>&1", $fetch_output, $fetch_result);
            if (!$isQuiet && $cli && $git) {
                $cli->output("\nGit fetch output:\n" . implode("\n", $fetch_output));
                if ($fetch_result !== 0) {
                    $cli->warning("Git fetch failed with code: " . $fetch_result);
                }
            }
            
            // Check if branch exists and use it, otherwise stick with master
            $verify_output = [];
            $verify_result = 0;
            exec("cd $checkoutRepositoryDirectoryFullPath && git rev-parse --verify $branch 2>&1", $verify_output, $verify_result);
            $branchExists = ($verify_result === 0);
            
            if (!$branchExists && !$isQuiet && $cli && $git) {
                $cli->warning("Branch '$branch' not found: " . implode("\n", $verify_output));
            }
            
            $actualBranch = $branchExists ? $branch : 'master';
            if (!$isQuiet && $cli && $git) {
                $cli->output("\n=== Git Branch Operations ===");
                $cli->output("Checking out branch: $actualBranch");
            }
            
            $checkout_output = [];
            exec("cd $checkoutRepositoryDirectoryFullPath && git checkout $actualBranch 2>&1", $checkout_output);
            if (!$isQuiet && $cli && $git) {
                $cli->output("Checkout output:\n" . implode("\n", $checkout_output));
            }
            
            if (!$isQuiet && $cli && $git) {
                $cli->output("\nPulling latest changes from: $actualBranch");
            }
            
            $pull_output = [];
            exec("cd $checkoutRepositoryDirectoryFullPath && git pull origin $actualBranch 2>&1", $pull_output);
            if (!$isQuiet && $cli && $git) {
                $cli->output("Pull output:\n" . implode("\n", $pull_output));
            }
        
        // Set proper permissions
        system("cd $checkoutRepositoryDirectoryFullPath && chmod -R 775 .");
        
        // Use the git repository
        $git = new VersionControl_Git($checkoutRepositoryDirectoryFullPath);
        
        // Get commits from the specified branch
        try {
            // Capture any potential error output
            ob_start();
            // ob_start();
            try {
                if (!$isQuiet && $cli) {
                    if( $level >= 3 )
                        $cli->output("\n=== Getting Commits ===");
                    $cli->output("Attempting to fetch commits from branch: $branch");
                }
                // Buffer git command output
                ob_start();
                $gitCommitMessages = $git->getCommits($branch, $limit);
                ob_end_clean();
                
                if (!$isQuiet && $cli && $level >= 3) {
                    $cli->output("Successfully retrieved commits");
                }
            } catch (Exception $e) {
                // Clean any error output
                ob_end_clean();
                if (!$isQuiet && $cli && $level >= 4) {
                    $cli->error("Error getting commits: Some errors in executing git command");
                }
                $gitCommitMessages = [];
            }
            
            if (empty($gitCommitMessages) && $branch !== 'master') {
                // If no commits found and we're not already on master, try master branch
                ob_start();
                system("cd $checkoutRepositoryDirectoryFullPath && git checkout master 2>/dev/null");
                system("cd $checkoutRepositoryDirectoryFullPath && git pull origin master 2>/dev/null");
                ob_end_clean();
                try {
                    if (!$isQuiet && $cli)
                    {
                        $cli->output("Attempting to fetch commits from branch: master");
                    }
                    $gitCommitMessages = $git->getCommits('master', $limit);
                } catch (Exception $e) {
                    $gitCommitMessages = [];
                }
            }
        } catch (Exception $e) {
            ob_end_clean(); // Clean up any remaining error output
            if (!$isQuiet) {
                $cli->warning("Branch change required for '$branch' - trying master");
            }
            $gitCommitMessages = [];
        }
        
        // Capture and clean output buffer
        $captured_output = ob_get_contents();
        ob_end_clean();

        // Output consolidated in initial message

        // If no commits found on master, try 'master'
        if (is_array($gitCommitMessages) && count($gitCommitMessages) === 0) {
                try {
                    // Start output buffering
                    ob_start();

                    $gitCommitMessages = $git->getCommits('master', $limit);
                    // Capture the output (optional - if you need to see what was captured)
                    $captured_output = ob_get_contents();

                    // Clean (discard) the buffer and stop buffering
                    ob_end_clean();

                    if ( !$isQuiet )
                    {
                        $cli->output( "Found: " . count($gitCommitMessages) . " logs on 'master' branch" );
                    }
                } catch (Exception $e) {
                    $cli->output("Git error on 'master' branch: " . $e->getMessage());
                    $gitCommitMessages = [];
                }
        }
        /// var_dump( $gitCommitMessages[0] );
        return $gitCommitMessages;
    }
    else
    {
        if (!$isQuiet && $cli) {
            $cli->output("\n=== Starting Clone Process ===");
            $cli->output("Source URL: $repositoryURL.git");
            $cli->output("Target directory: $repositoryFullPath");
            $cli->output("Vendor: $repositoryPackageVendorName");
            $cli->output("Repository: $repositoryName");
            $cli->output("Base directory exists: " . (is_dir($checkoutDirectoryRootPathFullRoot) ? "Yes" : "No"));
            $cli->output("Full path exists: " . (is_dir($repositoryFullPath) ? "Yes" : "No"));
            $cli->output("=== Clone Configuration ===");
        }

            // Try direct git clone
            try {
                ob_start();
                $clone_output = [];
                $clone_command = sprintf(
                    "cd %s && git clone %s %s 2>&1",
                    escapeshellarg($checkoutDirectoryRootPathFullRoot),
                    escapeshellarg($repositoryURL . ".git"),
                    escapeshellarg($repositoryName)
                );
                
                if (!$isQuiet && $cli) {
                    $cli->output("\n=== Executing Clone Command ===");
                    $cli->output("Working directory: $checkoutDirectoryRootPathFullRoot");
                    $cli->output("Full command: $clone_command");
                    $cli->output("=== Clone Output ===");
                }
                
                exec($clone_command, $clone_output, $clone_result);
                
                if ($clone_result !== 0) {
                    if (!$isQuiet && $cli) {
                        $cli->error("Git clone failed with code $clone_result:");
                        $cli->error(implode("\n", $clone_output));
                    }
                    return false;
                }
                
                // Wait for filesystem
                sleep(1);
                
                // Double check directory exists and is readable
                if (!is_dir($repositoryFullPath) || !is_readable($repositoryFullPath)) {
                    if (!$isQuiet && $cli) {
                        $cli->error("Repository directory not readable after clone: $repositoryFullPath");
                    }
                    return false;
                }
                
                ob_end_clean();
                sleep(1);

                // Successfully cloned, now use the repository directly
                $git = new VersionControl_Git($repositoryFullPath);
                
                try {
                    // Try original branch first, but catch failures silently
                    try {
                        ob_start();
                        $gitCommitMessages = $git->getCommits($branch, $limit);
                        ob_end_clean();
                        
                        if (!empty($gitCommitMessages)) {
                            if (!$isQuiet && $cli) {
                                $cli->output("Found " . count($gitCommitMessages) . " logs on '$branch' branch");
                            }
                            return $gitCommitMessages;
                        }
                    } catch (Exception $e) {
                        ob_end_clean();
                        if (!$isQuiet && $cli) {
                            $cli->output("Trying master branch instead...");
                        }
                    }
                    
                    // Always try master branch as fallback
                    ob_start();
                    $gitCommitMessages = $git->getCommits('master', $limit);
                    ob_end_clean();
                    
                    if (!empty($gitCommitMessages)) {
                        if (!$isQuiet && $cli) {
                            $cli->output("Found " . count($gitCommitMessages) . " logs on 'master' branch");
                        }
                        return $gitCommitMessages;
                    }
                    
                    if (!$isQuiet && $cli) {
                        $cli->warning("No commits found in any branch");
                    }
                    return [];
                } catch (Exception $e) {
                    if (!$isQuiet && $cli) {
                        $cli->warning("Unable to get commits, skipping repository");
                    }
                    return false;
                }
            } catch (Exception $e) {
                if (!$isQuiet && $cli) {
                    $cli->error("Clone exception: " . $e->getMessage());
                }
                return false;
            }
            
        // Test if directory exists already checked out / cloned
        $checkoutExists = file_exists( $checkoutRepositoryDirectoryFullPath );
        if( $checkoutExists == true )
        {
            // Start output buffering
            ob_start();

            // Required to work with git checkout
            system("git config --global --add safe.directory $checkoutRepositoryDirectoryFullPath");

            // Required to work with git repo default branch
            // Output combined in initial message
            
            // Suppress git operation output but keep important messages
            // Suppress all git output
            system("cd $checkoutRepositoryDirectoryFullPath && git clean -fdx >/dev/null 2>&1");
            system("cd $checkoutRepositoryDirectoryFullPath && git fetch origin >/dev/null 2>&1");
            
            // Try to use provided branch first, if it fails, get default branch
            $actualBranch = getDefaultBranch($checkoutRepositoryDirectoryFullPath, $cli);
            
                    if (!$isQuiet) {
                if ($actualBranch !== $branch) {
                    $cli->output("Switching from '$branch' to '$actualBranch' branch");
                }
            }
            
            ob_start();
            system("cd $checkoutRepositoryDirectoryFullPath && git checkout $actualBranch 2>/dev/null");
            ob_end_clean();
            
            if ($branch != $actualBranch) {
                if (!$isQuiet) {
                    $cli->output("Branch '$branch' not found, using '$actualBranch' instead");
                }
                ob_start();
                system("cd $checkoutRepositoryDirectoryFullPath && git checkout $actualBranch");
                ob_end_clean();
            }
            
            if (!$isQuiet) {
                $cli->output("Pulling latest changes from '$actualBranch' branch");
            }
            
            ob_start();
            system("cd $checkoutRepositoryDirectoryFullPath && git pull origin $actualBranch 2>/dev/null");
            ob_end_clean();

            // Set proper permissions (suppress output)
            system("cd $checkoutRepositoryDirectoryFullPath && chmod -R 775 . 2>/dev/null");

            // Use the git repository
            $git = new VersionControl_Git($checkoutRepositoryDirectoryFullPath);

            // Get commits from the specified branch
            try {
                // Capture any potential error output
                ob_start();
                $gitCommitMessages = $git->getCommits($branch, $limit);
                ob_end_clean();

                if (empty($gitCommitMessages) && $branch !== 'master') {
                    // If no commits found and we're not already on master, try master branch
                    ob_start();
                    system("cd $checkoutRepositoryDirectoryFullPath && git checkout master");
                    system("cd $checkoutRepositoryDirectoryFullPath && git pull origin master");
                    $gitCommitMessages = $git->getCommits('master', $limit);
                    ob_end_clean();
                }
            } catch (Exception $e) {
                ob_end_clean(); // Clean up any remaining error output
                if (!$isQuiet) {
                    $cli->warning("Branch change required for '$branch' - trying master");
                }
                $gitCommitMessages = [];
            }

            // Capture and clean output buffer
            $captured_output = ob_get_contents();
            ob_end_clean();

            if ( !$isQuiet )
            {
                $cli->output( "Processing logs for branch, `master` of $nodeURL" );
            }

            // If no commits found on master, try 'master'
            if (is_array($gitCommitMessages) && count($gitCommitMessages) === 0)
            {
                // Start output buffering
                ob_start();

                $gitCommitMessages = $git->getCommits('master', $limit);
                // Capture the output (optional - if you need to see what was captured)
                $captured_output = ob_get_contents();

                // Clean (discard) the buffer and stop buffering
                ob_end_clean();

                if ( !$isQuiet )
                {
                    $cli->output( "Found: " . count($gitCommitMessages) . " logs on 'master' branch" );
                }
            }
            
           
            /// var_dump( $gitCommitMessages[0] );
            return $gitCommitMessages;
        }
    }

    // Clean any remaining output buffer
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    return $ret;
}

?>