#!/bin/bash

source ~/.nvm/nvm.sh
nvm use node

echo '------------------------------'
echo ' run build'
echo '------------------------------'
vendor/bin/webpack install vendor/sunnysideup/what-is-modified/client
vendor/bin/webpack build vendor/sunnysideup/what-is-modified/client --no-jquery
echo '------------------------------'
